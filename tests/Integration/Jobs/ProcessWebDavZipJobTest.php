<?php

declare(strict_types=1);

namespace Tests\Integration\Jobs;

use App\DTO\Zip\ZipArchiveContentsDto;
use App\Events\Video\VideoQueuedForIngest;
use App\Jobs\ProcessWebDavZipJob;
use App\Models\Clip;
use App\Models\User;
use App\Models\Video;
use App\Notifications\WebDavUploadRejectedNotification;
use App\Services\Contracts\UnzipServiceInterface;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;
use Tests\Support\FakeUnzipService;

final class ProcessWebDavZipJobTest extends DatabaseTestCase
{
    public function testRejectsArchiveWithInvalidCsvAndNotifiesUploader(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        Notification::fake();
        Storage::fake('import');
        Storage::disk('import')->put('webdav/42/archive.zip', 'zip-content');
        $fakeUnzip = (new FakeUnzipService())->withArchiveContents(new ZipArchiveContentsDto(
            ['video.mp4', 'info.csv'],
            ['info.csv' => "filename;start;end;note;bundle;role;submitted_by;preferred_channel\nother.mp4;;;;;;;\n"],
        ));
        $this->app->instance(UnzipServiceInterface::class, $fakeUnzip);
        $user = User::factory()->create();

        ProcessWebDavZipJob::dispatchSync(disk: 'import', path: 'webdav/42/archive.zip', userId: $user->id);

        $this->assertSame(0, $fakeUnzip->extractSingleCallCount);
        Storage::disk('import')->assertMissing('webdav/42/archive.zip');
        $this->assertSame(0, Video::query()->count());
        Event::assertNotDispatched(VideoQueuedForIngest::class);
        Notification::assertSentTo(
            $user,
            WebDavUploadRejectedNotification::class,
            static fn (WebDavUploadRejectedNotification $notification): bool => $notification->archive === 'archive.zip'
                && $notification->problems[0]->reason === 'video_missing',
        );
    }

    public function testRejectsArchiveWithInvalidCsvWithoutKnownUploader(): void
    {
        Notification::fake();
        Storage::fake('import');
        Storage::disk('import')->put('webdav/42/archive.zip', 'zip-content');
        $fakeUnzip = (new FakeUnzipService())->withArchiveContents(new ZipArchiveContentsDto(['info.csv'], ['info.csv' => '']));
        $this->app->instance(UnzipServiceInterface::class, $fakeUnzip);

        ProcessWebDavZipJob::dispatchSync(disk: 'import', path: 'webdav/42/archive.zip', userId: null);

        $this->assertSame(0, $fakeUnzip->extractSingleCallCount);
        Storage::disk('import')->assertMissing('webdav/42/archive.zip');
        Notification::assertNothingSent();
    }

    public function testExtractsZipAndFiresIngestEvent(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        Storage::fake('import');

        Storage::disk('import')->put('webdav/42/archive.zip', 'zip-content');
        Storage::disk('import')->put('webdav/42/video.mp4', 'video-content');

        $fakeUnzip = (new FakeUnzipService())->withExtractResult(true);
        $this->app->instance(UnzipServiceInterface::class, $fakeUnzip);

        $user = User::factory()->create();

        ProcessWebDavZipJob::dispatchSync(
            disk: 'import',
            path: 'webdav/42/archive.zip',
            userId: $user->id,
        );

        $this->assertSame(1, $fakeUnzip->extractSingleCallCount);
        Event::assertDispatched(VideoQueuedForIngest::class);
        Storage::disk('import')->assertMissing('webdav/42/archive.zip');
    }

    public function testCsvFileIsSkippedFromVideoCreationAndDoesNotTriggerIngest(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        Storage::fake('import');

        Storage::disk('import')->put('webdav/42/archive.zip', 'zip-content');
        Storage::disk('import')->put('webdav/42/video.mp4', 'video-content');
        Storage::disk('import')->put('webdav/42/notiz.csv', "filename;hash;size_mb;start;end;note;bundle;role;submitted_by\r\nvideo.mp4;;;;;test note;;;\r\n");

        $fakeUnzip = (new FakeUnzipService())->withExtractResult(true);
        $this->app->instance(UnzipServiceInterface::class, $fakeUnzip);

        ProcessWebDavZipJob::dispatchSync(
            disk: 'import',
            path: 'webdav/42/archive.zip',
            userId: null,
        );

        // only the video file triggers ingest — not the CSV
        Event::assertDispatched(VideoQueuedForIngest::class, 1);
        Storage::disk('import')->assertMissing('webdav/42/archive.zip');
    }

    public function testVideoWithoutCsvBelongsToTheUploader(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $user = User::factory()->withOwnTeam()->create(['submitted_name' => 'Mara']);

        $this->importVideo($user);

        $video = Video::query()->sole();
        $this->assertTrue($video->clips()->sole()->user->is($user));
        $this->assertSame('Mara', $video->clips()->sole()->submitted_by);
        $this->assertNotNull($video->team_id);
    }

    public function testVideoWithUnknownSubmitterNameBelongsToTheUploader(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $user = User::factory()->withOwnTeam()->create(['submitted_name' => 'Mara']);

        $this->importVideo($user, "video.mp4;00:05;00:20;Note;;F;Marra;\n");

        $clip = Video::query()->sole()->clips()->sole();
        $this->assertTrue($clip->user->is($user));
        $this->assertSame('Marra', $clip->submitted_by);
        $this->assertSame('Note', $clip->note);
    }

    public function testCsvOnlyDescribesTheUploadedVideoAndNotAnOlderOneWithTheSameName(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $other = User::factory()->withOwnTeam()->create(['submitted_name' => 'Jonas']);
        $olderVideo = Video::factory()->create(['original_name' => 'video.mp4']);
        $olderClip = Clip::factory()->for($olderVideo, 'video')->forUser($other)->create([
            'start_sec' => 5,
            'end_sec' => 20,
            'role' => 'F',
            'note' => 'Note of Jonas',
            'submitted_by' => 'Jonas',
        ]);
        $user = User::factory()->withOwnTeam()->create(['submitted_name' => 'Mara']);

        $this->importVideo($user, "video.mp4;00:05;00:20;Note of Mara;;F;Mara;\n");

        $this->assertSame('Note of Jonas', $olderClip->refresh()->note);
        $this->assertSame('Jonas', $olderClip->submitted_by);
        $this->assertSame(1, $olderVideo->clips()->count());
        $newClip = Video::query()->whereKeyNot($olderVideo->getKey())->sole()->clips()->sole();
        $this->assertSame('Note of Mara', $newClip->note);
        $this->assertSame(5, $newClip->start_sec);
        $this->assertTrue($newClip->user->is($user));
        Storage::disk('import')->assertMissing('webdav/42/info.csv');
    }

    public function testRetryAssignsTheVideosAFailedAttemptLeftBehind(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $user = User::factory()->withOwnTeam()->create(['submitted_name' => 'Mara']);
        $this->importVideo($user);
        $video = Video::query()->sole();
        $video->clips()->forceDelete();
        $video->update(['team_id' => null]);
        $unzip = new FakeUnzipService();
        $this->app->instance(UnzipServiceInterface::class, $unzip);

        $job = new ProcessWebDavZipJob(disk: 'import', path: 'webdav/42/archive.zip', userId: $user->getKey());
        $job->withFakeQueueInteractions();
        $job->job->attempts = 2;
        $this->app->call([$job, 'handle']);

        $this->assertSame(0, $unzip->extractSingleCallCount);
        $this->assertTrue(Video::query()->sole()->clips()->sole()->user->is($user));
        $this->assertNotNull($video->refresh()->team_id);
        Event::assertDispatchedTimes(VideoQueuedForIngest::class, 1);
    }

    private function importVideo(User $uploader, string $csvLines = ''): void
    {
        Storage::fake('import');
        Storage::disk('import')->put('webdav/42/archive.zip', 'zip-content');
        Storage::disk('import')->put('webdav/42/video.mp4', 'video-content');
        if ($csvLines !== '') {
            Storage::disk('import')->put(
                'webdav/42/info.csv',
                "filename;start;end;note;bundle;role;submitted_by;preferred_channel\n" . $csvLines,
            );
        }
        $this->app->instance(UnzipServiceInterface::class, new FakeUnzipService()->withExtractResult(true));

        ProcessWebDavZipJob::dispatchSync(
            disk: 'import',
            path: 'webdav/42/archive.zip',
            userId: $uploader->getKey(),
        );
    }

    public function testSkipsIfZipExtractionFails(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        Storage::fake('import');
        Storage::disk('import')->put('webdav/42/broken.zip', 'bad-zip');

        $fakeUnzip = (new FakeUnzipService())->withExtractResult(false);
        $this->app->instance(UnzipServiceInterface::class, $fakeUnzip);

        ProcessWebDavZipJob::dispatchSync(
            disk: 'import',
            path: 'webdav/42/broken.zip',
            userId: null,
        );

        Event::assertNotDispatched(VideoQueuedForIngest::class);
        Storage::disk('import')->assertExists('webdav/42/broken.zip');
    }
}
