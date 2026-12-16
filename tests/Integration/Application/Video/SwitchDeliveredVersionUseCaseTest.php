<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Video;

use App\Application\Video\SwitchDeliveredVersionUseCase;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Enum\Video\DeliveredVersionEnum;
use App\Exceptions\Video\VersionNotSwitchableException;
use App\Exceptions\Video\VideoException;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Notifications\VideoVersionSwitchedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use App\Facades\PathBuilder;
use Tests\DatabaseTestCase;
use Illuminate\Support\Number;
use Symfony\Component\Process\Process;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The submitter decides which of the two files of a video is handed out, also after the fact.
 */
final class SwitchDeliveredVersionUseCaseTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        Storage::fake('public');
        config()->set('preview.default_disk', 'public');
    }

    public function testTheOtherFileIsHandedOutFromNowOn(): void
    {
        $video = $this->blurredVideo();

        $switched = app(SwitchDeliveredVersionUseCase::class)->handle($video);

        $video->refresh();
        self::assertSame(DeliveredVersionEnum::ORIGINAL, $switched);
        self::assertSame(DeliveredVersionEnum::ORIGINAL, $video->delivered_version);
        self::assertSame('videos/original.mp4', $video->path);
        self::assertSame('videos/blurred.mp4', $video->source_path);
        self::assertNotNull($video->version_switched_at);
    }

    public function testSwitchingBackHandsOutTheBlurredFileAgain(): void
    {
        $video = $this->blurredVideo();
        $useCase = app(SwitchDeliveredVersionUseCase::class);

        $useCase->handle($video);
        $useCase->handle($video->refresh());

        $video->refresh();
        self::assertSame(DeliveredVersionEnum::BLURRED, $video->delivered_version);
        self::assertSame('videos/blurred.mp4', $video->path);
    }

    public function testSwitchAndSwitchBackPersistTheCurrentFileSizeForDisplay(): void
    {
        $video = $this->blurredVideo();
        $disk = Storage::disk('local');
        $process = new Process([config('laravel-ffmpeg.ffmpeg.binaries'), '-v', 'error', '-y',
            '-i', $disk->path($video->source_path), '-t', '1', '-an', '-c:v', 'libx264',
            '-preset', 'ultrafast', '-threads', '1', $disk->path($video->path)]);
        $process->mustRun();
        $originalBytes = filesize($disk->path($video->source_path));
        $blurredBytes = filesize($disk->path($video->path));
        self::assertNotSame($originalBytes, $blurredBytes);
        $video->update(['bytes' => $blurredBytes]);
        $useCase = $this->app->make(SwitchDeliveredVersionUseCase::class);

        $useCase->handle($video);

        $current = $video->fresh();
        self::assertSame($originalBytes, (int) $current->bytes);
        self::assertSame(filesize($disk->path($current->path)), (int) $current->bytes);
        self::assertSame(Number::fileSize($originalBytes), $current->humanReadableSize);
        self::assertSame(1, (int) $current->delivery_revision);

        $useCase->handle($current);

        $current = $video->fresh();
        self::assertSame($blurredBytes, (int) $current->bytes);
        self::assertSame(filesize($disk->path($current->path)), (int) $current->bytes);
        self::assertSame(Number::fileSize($blurredBytes), $current->humanReadableSize);
        self::assertSame(2, (int) $current->delivery_revision);
    }

    public static function sizeReadFailures(): array
    {
        return ['default storage configuration' => [false], 'storage exception' => [true]];
    }

    #[DataProvider('sizeReadFailures')]
    public function testUnreadableTargetSizeLeavesTheDeliveryUnchanged(bool $throw): void
    {
        $video = $this->blurredVideo();
        $clip = Clip::factory()->forVideo($video)->create(['preview_path' => 'previews/old.mp4']);
        Storage::disk('public')->put('previews/old.mp4', 'retained preview');
        Storage::disk('local')->delete($video->source_path);
        config()->set('filesystems.disks.unreadable', [
            'driver' => 'local', 'root' => Storage::disk('local')->path(''), 'throw' => $throw,
        ]);
        $video->update(['disk' => 'unreadable']);
        $before = $video->fresh()->getAttributes();

        try {
            $this->app->make(SwitchDeliveredVersionUseCase::class)->handle($video);
            self::fail('A target without readable size must not be delivered.');
        } catch (VersionNotSwitchableException $exception) {
            self::assertSame('The target video size could not be read.', $exception->getMessage());
            self::assertInstanceOf(\League\Flysystem\UnableToRetrieveMetadata::class, $exception->getPrevious());
        }

        self::assertSame($before, $video->fresh()->getAttributes());
        self::assertSame('previews/old.mp4', $clip->fresh()->preview_path);
        self::assertSame('retained preview', Storage::disk('public')->get('previews/old.mp4'));
        Notification::assertNothingSent();
        $this->assertDatabaseMissing('activity_log', [
            'description' => 'Delivered video version switched', 'subject_id' => $video->getKey(),
        ]);
    }

    public function testThePreviewsAreMadeAgainFromTheFileThatIsHandedOut(): void
    {
        $video = $this->blurredVideo();
        $clip = Clip::factory()->forVideo($video)->create(['preview_path' => 'previews/old.mp4',
             'start_sec' => 0,
             'end_sec' => 1]);

        app(SwitchDeliveredVersionUseCase::class)->handle($video);

        self::assertSame(PathBuilder::forPreviewByClip($clip), $clip->refresh()->preview_path);
        Storage::disk('public')->assertExists($clip->preview_path);
        self::assertGreaterThan(0, Storage::disk('public')->size($clip->preview_path));
    }

    public function testAChannelThatDownloadedItIsTold(): void
    {
        $video = $this->blurredVideo();
        $channel = Channel::factory()->create();
        $operator = User::factory()->create();
        $channel->channelUsers()->attach($operator->getKey(), ['is_user_verified' => true]);
        $assignment = Assignment::factory()->forVideo($video)->forChannel($channel)
            ->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->forAssignment($assignment)->create();

        app(SwitchDeliveredVersionUseCase::class)->handle($video);

        Notification::assertSentTo($operator, VideoVersionSwitchedNotification::class);
    }

    public function testAChannelThatOnlyHoldsAnOfferIsNotTold(): void
    {
        $video = $this->blurredVideo();
        $channel = Channel::factory()->create();
        $operator = User::factory()->create();
        $channel->channelUsers()->attach($operator->getKey(), ['is_user_verified' => true]);
        Assignment::factory()->forVideo($video)->forChannel($channel)
            ->create(['status' => StatusEnum::NOTIFIED->value, 'expires_at' => now()->addWeek()]);

        app(SwitchDeliveredVersionUseCase::class)->handle($video);

        Notification::assertNothingSentTo($operator);
    }

    public function testAVideoWithOnlyOneVersionCannotSwitch(): void
    {
        $video = Video::factory()->create(['path' => 'videos/only.mp4']);

        $this->expectException(VersionNotSwitchableException::class);

        app(SwitchDeliveredVersionUseCase::class)->handle($video);
    }

    public function testCallersCanHandleASwitchRefusalAsAVideoFailure(): void
    {
        $video = Video::factory()->create(['path' => 'videos/only.mp4']);

        $this->expectException(VideoException::class);

        $this->app->make(SwitchDeliveredVersionUseCase::class)->handle($video);
    }

    public function testAVideoWhoseFilesAreGoneCannotSwitch(): void
    {
        $video = $this->blurredVideo();
        $video->update(['processing_status' => ProcessingStatusEnum::Deleted]);

        $this->expectException(VersionNotSwitchableException::class);

        app(SwitchDeliveredVersionUseCase::class)->handle($video->refresh());
    }

    public function testTheSwitchIsWrittenToTheActivityLog(): void
    {
        $video = $this->blurredVideo();

        app(SwitchDeliveredVersionUseCase::class)->handle($video, User::factory()->create());

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'videos',
            'description' => 'Delivered video version switched',
            'subject_id' => $video->getKey(),
        ]);
    }

    private function blurredVideo(): Video
    {
        $fixture = file_get_contents(base_path('tests/Fixtures/Inbox/Videos/standalone.mp4'));
        Storage::disk('local')->put('videos/blurred.mp4', $fixture);
        Storage::disk('local')->put('videos/original.mp4', $fixture);

        return Video::factory()->create([
            'disk' => 'local',
            'path' => 'videos/blurred.mp4',
            'source_path' => 'videos/original.mp4',
            'delivered_version' => DeliveredVersionEnum::BLURRED->value,
            'processing_status' => ProcessingStatusEnum::Completed,
        ]);
    }
}
