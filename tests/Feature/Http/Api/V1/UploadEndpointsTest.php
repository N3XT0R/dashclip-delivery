<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Api\V1;

use App\Events\Video\VideoQueuedForIngest;
use App\Models\Clip;
use App\Models\UploadSession;
use App\Models\User;
use App\Models\Video;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class UploadEndpointsTest extends DatabaseTestCase
{
    private const string URL = '/api/v1/uploads';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00:00');
        Storage::fake('local');
        Storage::fake('videos');
        Event::fake([VideoQueuedForIngest::class]);
    }

    public function testAnInterruptedUploadContinuesAndCreatesTheVideo(): void
    {
        $user = $this->actingUser();
        $file = $this->mp4();
        $url = $this->open($file)->assertCreated()->assertHeader('Tus-Resumable', '1.0.0')->headers->get('Location');

        $this->send($url, 0, substr($file, 0, 400))->assertNoContent()
            ->assertHeader('Upload-Offset', '400')
            ->assertHeaderMissing('Upload-Video');
        $this->assertDatabaseCount('videos', 0);

        // the client lost the answer and asks where to continue
        $this->call('HEAD', $url)->assertOk()
            ->assertHeader('Upload-Offset', '400')
            ->assertHeader('Upload-Length', '1000')
            ->assertHeader('Upload-Expires', 'Tue, 29 Dec 2026 09:00:00 GMT');
        $last = $this->send($url, 400, substr($file, 400))->assertNoContent()->assertHeader('Upload-Offset', '1000');

        $clip = Clip::query()->with('video')->where('user_id', $user->getKey())->sole();
        self::assertSame([5, 30], [$clip->start_sec, $clip->end_sec]);
        self::assertSame(['Fahrt 1.mp4', 1000], [$clip->video->original_name, (int) $clip->video->bytes]);
        self::assertSame($file, Storage::disk('videos')->get($clip->video->path));
        self::assertSame(route('api.v1.videos.show', $clip->video), $last->headers->get('Upload-Video'));
        self::assertSame([], Storage::disk('local')->allFiles());
        Event::assertDispatchedTimes(VideoQueuedForIngest::class, 1);

        $this->getJson($url)->assertOk()->assertJsonPath('data.video_id', $clip->video->getKey());
        $this->send($url, 1000, '')->assertNoContent();
        $this->assertDatabaseCount('videos', 1);
    }

    public function testSendingTheSameFileAgainReturnsTheEarlierUpload(): void
    {
        $this->actingUser();
        $file = $this->mp4();
        $hash = hash('sha256', $file);
        $url = $this->open($file, ['sha256' => strtoupper($hash)])->assertCreated()->headers->get('Location');
        $this->send($url, 0, substr($file, 0, 600));

        $this->open($file, ['sha256' => $hash])->assertOk()
            ->assertHeader('Location', $url)
            ->assertHeader('Upload-Offset', '600');
        $this->send($url, 600, substr($file, 600))->assertNoContent();
        $this->open($file, ['sha256' => $hash])->assertOk()->assertJsonPath('data.offset', 1000);
        $this->assertDatabaseCount('videos', 1);

        // the video was removed in the meantime, so the file may be sent again
        Video::query()->sole()->delete();
        $this->open($file, ['sha256' => $hash])->assertCreated();
    }

    public function testAnotherUserNeitherSeesNorReusesAnUpload(): void
    {
        $file = $this->mp4();
        $session = UploadSession::factory()->create(['hash' => hash('sha256', $file)]);
        $this->actingUser();
        $url = self::URL . '/' . $session->uuid;

        $this->getJson($url)->assertNotFound();
        $this->send($url, 0, $file)->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->open($file, ['sha256' => (string) $session->hash])->assertCreated();
    }

    public function testPartsThatDoNotFitAreRefusedAndChangeNothing(): void
    {
        $session = $this->sessionOf($this->actingUser());
        $url = self::URL . '/' . $session->uuid;

        $this->send($url, 0, str_repeat('x', 300))->assertNoContent();
        $this->send($url, 200, 'x')->assertConflict();
        $this->send($url, 300, str_repeat('x', 701))->assertStatus(413);
        $this->call('PATCH', $url, server: ['CONTENT_TYPE' => 'text/plain', 'HTTP_UPLOAD_OFFSET' => '300'], content: 'x')
            ->assertStatus(415);
        $this->call('PATCH', $url, server: ['CONTENT_TYPE' => 'application/offset+octet-stream'], content: 'x')
            ->assertBadRequest();

        self::assertSame(300, $session->refresh()->received_bytes);
        $this->send($url, 300, 'xx')->assertNoContent();
        self::assertSame(302, Storage::disk('local')->size($session->partPath()));
    }

    public function testAFileThatIsNoVideoIsDiscarded(): void
    {
        $session = $this->sessionOf($this->actingUser());

        $this->send(self::URL . '/' . $session->uuid, 0, str_repeat('x', 1000))->assertUnprocessable();

        $this->assertModelMissing($session);
        $this->assertDatabaseCount('videos', 0);
        self::assertSame([], Storage::disk('local')->allFiles());
    }

    public function testAFileWithAnotherChecksumIsDiscarded(): void
    {
        $session = $this->sessionOf($this->actingUser(), ['hash' => str_repeat('a', 64)]);

        $this->send(self::URL . '/' . $session->uuid, 0, $this->mp4())->assertUnprocessable();

        $this->assertModelMissing($session);
        $this->assertDatabaseCount('videos', 0);
    }

    public function testASecondRequestCannotWriteOrCancelAtTheSameTime(): void
    {
        $session = $this->sessionOf($this->actingUser());
        $url = self::URL . '/' . $session->uuid;
        Cache::lock('upload-session:' . $session->getKey(), 60)->get();

        $this->send($url, 0, 'x')->assertStatus(423);
        $this->deleteJson($url)->assertStatus(423);
        $this->assertModelExists($session);
    }

    public function testCancellingRemovesTheReceivedParts(): void
    {
        $session = $this->sessionOf($this->actingUser());
        $url = self::URL . '/' . $session->uuid;
        $this->send($url, 0, 'part')->assertNoContent();

        $this->deleteJson($url)->assertNoContent();

        $this->assertModelMissing($session);
        self::assertSame([], Storage::disk('local')->allFiles());
    }

    public function testOnlyFiveUploadsMayBeUnfinished(): void
    {
        $user = $this->actingUser();
        UploadSession::factory()->for($user)->count(4)->create();
        UploadSession::factory()->for($user)->create(['received_bytes' => 1000]);
        UploadSession::factory()->for($user)->create(['expires_at' => now()]);

        $this->open($this->mp4())->assertCreated();
        $this->open($this->mp4())->assertConflict();
    }

    /**
     * @param array<string, string> $metadata
     */
    #[DataProvider('invalidFiles')]
    public function testOpeningNeedsAValidDescription(array $metadata, int $length, string $field): void
    {
        config()->set('livewire.temporary_file_upload.rules', ['required', 'max:1']);
        $this->actingUser();

        $this->open(str_repeat('x', $length), $metadata)->assertUnprocessable()->assertJsonValidationErrors([$field]);
    }

    /**
     * @return iterable<string, array{array<string, string>, int, string}>
     */
    public static function invalidFiles(): iterable
    {
        yield 'too large' => [[], 1025, 'length'];
        yield 'empty' => [[], 0, 'length'];
        yield 'other file type' => [['filename' => 'notes.txt'], 10, 'filename'];
        yield 'end before start' => [['end_sec' => '5'], 10, 'end_sec'];
        yield 'no checksum' => [['sha256' => 'abc'], 10, 'sha256'];
    }

    public function testExpiredUploadsAreGoneAndCleanedUp(): void
    {
        $user = $this->actingUser();
        $session = $this->sessionOf($user);
        $url = self::URL . '/' . $session->uuid;
        $this->send($url, 0, 'part')->assertNoContent();
        $this->travel(23)->hours();
        $this->send($url, 4, 'more')->assertNoContent();
        $this->travel(23)->hours();
        $this->artisan('uploads:clean-expired')->expectsOutput('Removed 0 expired upload(s).')->assertSuccessful();

        $this->travel(1)->hours();
        $this->getJson($url)->assertNotFound();
        $this->artisan('uploads:clean-expired')->expectsOutput('Removed 1 expired upload(s).')->assertSuccessful();

        $this->assertModelMissing($session);
        self::assertSame([], Storage::disk('local')->allFiles());
    }

    public function testClientsLearnTheCapabilitiesWithoutATokenAndOtherVersionsAreRefused(): void
    {
        config()->set('livewire.temporary_file_upload.rules', ['max:2048']);
        $this->call('OPTIONS', self::URL)->assertNoContent()
            ->assertHeader('Tus-Version', '1.0.0')
            ->assertHeader('Tus-Extension', 'creation,expiration,termination')
            ->assertHeader('Tus-Max-Size', '2097152');
        $this->postJson(self::URL)->assertUnauthorized();

        $this->actingUser();
        $this->postJson(self::URL, [], ['Tus-Resumable' => '0.2.2'])->assertStatus(412)
            ->assertHeader('Tus-Version', '1.0.0');
    }

    public function testAReadOnlyTokenCannotUpload(): void
    {
        Passport::actingAs(User::factory()->withOwnTeam()->standard()->create(), ['videos:read']);

        $this->open($this->mp4())->assertForbidden();
    }

    private function actingUser(): User
    {
        $user = User::factory()->withOwnTeam()->standard()->create();
        Passport::actingAs($user, ['videos:write', 'videos:read']);

        return $user;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function sessionOf(User $user, array $attributes = []): UploadSession
    {
        return UploadSession::factory()->for($user)->create($attributes);
    }

    /**
     * The first bytes of an MP4 file, enough to be recognised as one.
     */
    private function mp4(): string
    {
        return str_pad("\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom", 1000, 'dashcam');
    }

    /**
     * @param array<string, string> $metadata
     */
    private function open(string $file, array $metadata = []): TestResponse
    {
        $metadata += ['filename' => 'Fahrt 1.mp4', 'start_sec' => '5', 'end_sec' => '30'];

        return $this->postJson(self::URL, [], [
            'Tus-Resumable' => '1.0.0',
            'Upload-Length' => (string) strlen($file),
            'Upload-Metadata' => collect($metadata)
                ->map(static fn (string $value, string $key): string => $key . ' ' . base64_encode($value))
                ->push('relativePath bnVsbA==')
                ->implode(','),
        ]);
    }

    private function send(string $url, int $offset, string $part): TestResponse
    {
        return $this->call('PATCH', $url, server: [
            'CONTENT_TYPE' => 'application/offset+octet-stream',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_TUS_RESUMABLE' => '1.0.0',
            'HTTP_UPLOAD_OFFSET' => (string) $offset,
        ], content: $part);
    }
}
