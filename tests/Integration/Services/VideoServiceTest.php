<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\DTO\FileInfoDto;
use App\Facades\DynamicStorage;
use App\Models\Clip;
use App\Models\Video;
use App\Services\VideoService;
use Tests\DatabaseTestCase;

class VideoServiceTest extends DatabaseTestCase
{
    protected VideoService $videoService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->videoService = $this->app->make(VideoService::class);
    }


    public function testMissingFileRecoveryExcludesVideosThatStillHaveTheirFile(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $present = Video::factory()->create(['disk' => 'local',
             'path' => 'present.mp4',
             'processing_status' => \App\Enum\ProcessingStatusEnum::Completed]);
        $missing = Video::factory()->create(['disk' => 'local',
             'path' => 'missing.mp4',
             'processing_status' => \App\Enum\ProcessingStatusEnum::Completed]);
        \Illuminate\Support\Facades\Storage::disk('local')->put($present->path, 'video');

        self::assertSame([$missing->getKey()], $this->videoService->findVideosMissingFromStorage()->pluck('id')->all());
    }

    public function testDuplicateCleanupNotifiesTheUploader(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Notification::fake();
        $user = \App\Models\User::factory()->create();
        $video = Video::factory()->withClips(1, $user)->create(['disk' => 'local']);
        \Illuminate\Support\Facades\Storage::disk('local')->put($video->path, 'duplicate');

        self::assertTrue($this->videoService->deleteDuplicateVideo($video));

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $user,
            \App\Notifications\UserUploadDuplicatedNotification::class
        );
        $this->assertSoftDeleted($video);
    }

    public function testIsDuplicateReturnsFalse(): void
    {
        self::assertFalse($this->videoService->isDuplicate('non_existent_hash'));
    }

    public function testIsDuplicateReturnsTrue(): void
    {
        $hash = hash('sha256', 'duplicate_video_content');
        Video::factory()->create(['hash' => $hash]);
        self::assertTrue($this->videoService->isDuplicate($hash));
    }

    public function testCreateClipForVideoWorks(): void
    {
        $video = Video::factory()->create();
        $startSec = 10;
        $endSec = 20;
        $clip = $this->videoService->createClipForVideo($video, $startSec, $endSec);
        self::assertSame($startSec, $clip->start_sec);
        self::assertSame($endSec, $clip->end_sec);
        self::assertSame($video->getKey(), $clip->video_id);
    }


    public function testGetClipForVideoWorks(): void
    {
        $video = Video::factory()->create();
        $clip = Clip::factory()->create(['start_sec' => 5, 'end_sec' => 15, 'video_id' => $video->getKey()]);
        $fetchedClip = $this->videoService->getClipForVideo($video, 5, 15);
        self::assertNotNull($fetchedClip);
        self::assertSame($clip->getKey(), $fetchedClip->getKey());
    }


    public function testCreateVideoByDiskAndFileInfoDtoCreatesVideo(): void
    {
        $inboxPath = base_path('tests/Fixtures/Inbox');
        $diskName = 'inbox';
        $disk = DynamicStorage::fromPath($inboxPath);
        $fileInfoDtos = DynamicStorage::listFiles($disk);

        /** @var FileInfoDto $file */
        $file = $fileInfoDtos->first();
        self::assertInstanceOf(FileInfoDto::class, $file);

        // Act
        $video = $this->videoService->createVideoBydDiskAndFileInfoDto($diskName, $disk, $file);

        // Assert
        self::assertNotEmpty($video->hash);
        self::assertSame($file->extension, $video->ext);
        self::assertSame($file->path, $video->path);
        self::assertSame($diskName, $video->disk);
        self::assertSame($file->basename, $video->original_name);
        self::assertNull($video->meta);
        $existing = $this->videoService->createVideoBydDiskAndFileInfoDto($diskName, $disk, $file);
        self::assertSame($video->getKey(), $existing->getKey());

        $this->assertDatabaseHas('videos', [
            'hash' => $video->hash,
            'path' => $file->path,
            'disk' => $diskName,
        ]);
    }
}
