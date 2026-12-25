<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\DTO\FileInfoDto;
use App\Facades\DynamicStorage;
use App\Models\Clip;
use App\Enum\ProcessingStatusEnum;
use App\Models\User;
use App\Models\Video;
use App\Notifications\UserUploadDuplicatedNotification;
use App\Repository\TeamRepository;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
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
        self::assertSame($video->id, $clip->video_id);
    }


    public function testGetClipForVideoWorks(): void
    {
        $video = Video::factory()->create();
        $clip = Clip::factory()->create(['start_sec' => 5, 'end_sec' => 15, 'video_id' => $video->getKey()]);
        $fetchedClip = $this->videoService->getClipForVideo($video, 5, 15);
        self::assertNotNull($fetchedClip);
        self::assertSame($clip->id, $fetchedClip->id);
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

        $this->assertDatabaseHas('videos', [
            'hash' => $video->hash,
            'path' => $file->path,
            'disk' => $diskName,
        ]);
    }

    public function testCreatingTheSameFileTwiceReusesTheVideo(): void
    {
        $disk = DynamicStorage::fromPath(base_path('tests/Fixtures/Inbox'));
        $file = DynamicStorage::listFiles($disk)->first();

        $first = $this->videoService->createVideoBydDiskAndFileInfoDto('inbox', $disk, $file);
        $second = $this->videoService->createVideoBydDiskAndFileInfoDto('inbox', $disk, $file);

        self::assertFalse($second->wasRecentlyCreated);
        self::assertSame($first->getKey(), $second->getKey());
    }

    public function testDeleteDuplicateVideoRemovesTheFileAndTellsTheUploader(): void
    {
        Storage::fake('local');
        Notification::fake();
        $uploader = User::factory()->create();
        $video = Video::factory()->withClips(1, $uploader)->create();
        Storage::disk('local')->put($video->path, 'video-bytes');

        self::assertTrue($this->videoService->deleteDuplicateVideo($video));

        Storage::disk('local')->assertMissing($video->path);
        $this->assertSoftDeleted($video);
        Notification::assertSentTo($uploader, UserUploadDuplicatedNotification::class);
    }

    public function testDeleteDuplicateVideoTellsTheTeamOwnerWhenNoClipNamesAnUploader(): void
    {
        Storage::fake('local');
        Notification::fake();
        $owner = User::factory()->withOwnTeam()->create();
        $team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($owner);
        $video = Video::factory()->create(['team_id' => $team->getKey()]);

        $this->videoService->deleteDuplicateVideo($video);

        Notification::assertSentTo($owner, UserUploadDuplicatedNotification::class);
    }

    public function testFindVideosMissingFromStorageSkipsVideosWithTheirFile(): void
    {
        Storage::fake('local');
        $stored = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]);
        $missing = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]);
        Storage::disk('local')->put($stored->path, 'video-bytes');

        $found = $this->videoService->findVideosMissingFromStorage()->all();

        self::assertSame([$missing->getKey()], array_values(array_map(static fn (Video $video) => $video->getKey(), $found)));
    }

    public function testDeleteRemovesTheFileAndTheVideo(): void
    {
        Storage::fake('local');
        $video = Video::factory()->create();
        Storage::disk('local')->put($video->path, 'video-bytes');

        self::assertTrue($this->videoService->delete($video));

        Storage::disk('local')->assertMissing($video->path);
        $this->assertSoftDeleted($video);
    }
}
