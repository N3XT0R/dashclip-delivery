<?php

declare(strict_types=1);

namespace Tests\Unit\Commands;

use App\Jobs\ProcessWebDavZipJob;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class IngestWebDavCommandTest extends TestCase
{
    public function testQueuesZipFilesFoundInWebDavDirectories(): void
    {
        Queue::fake();
        Storage::fake('import');
        Storage::disk('import')->put('webdav/1/archive.zip', 'content');
        Storage::disk('import')->put('webdav/1/video.mp4', 'content');
        Storage::disk('import')->put('webdav/2/batch.zip', 'content');

        $this->travel(5)->minutes();
        $this->artisan('ingest:webdav')->assertExitCode(0);

        Queue::assertPushed(ProcessWebDavZipJob::class, 2);
        Queue::assertPushed(
            ProcessWebDavZipJob::class,
            static fn (ProcessWebDavZipJob $job): bool => $job->path === 'webdav/1/archive.zip' && $job->userId === 1,
        );
        Queue::assertPushed(
            ProcessWebDavZipJob::class,
            static fn (ProcessWebDavZipJob $job): bool => $job->path === 'webdav/2/batch.zip' && $job->userId === 2,
        );
    }

    public function testQueuesWithoutUploaderWhenTheDirectoryIsNoUserId(): void
    {
        Queue::fake();
        Storage::fake('import');
        Storage::disk('import')->put('webdav/shared/archive.zip', 'content');

        $this->travel(5)->minutes();
        $this->artisan('ingest:webdav')->assertExitCode(0);

        Queue::assertPushed(
            ProcessWebDavZipJob::class,
            static fn (ProcessWebDavZipJob $job): bool => $job->userId === null,
        );
    }

    public function testDoesNothingWhenNoZipsFound(): void
    {
        Queue::fake();
        Storage::fake('import');
        Storage::disk('import')->put('webdav/1/video.mp4', 'content');

        $this->travel(5)->minutes();
        $this->artisan('ingest:webdav')->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function testAZipThatChangedAMomentAgoWaitsForTheNextScan(): void
    {
        Queue::fake();
        Storage::fake('import');
        Storage::disk('import')->put('webdav/1/still-writing.zip', 'content');

        $this->artisan('ingest:webdav')->assertExitCode(0);
        Queue::assertNothingPushed();

        $this->travel(5)->minutes();
        $this->artisan('ingest:webdav')->assertExitCode(0);
        Queue::assertPushed(ProcessWebDavZipJob::class, 1);
    }
}
