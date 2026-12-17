<?php

declare(strict_types=1);

namespace Tests\Integration\Pipelines\Step;

use App\Constants\Config\DefaultConfigEntry;
use App\Enum\Ingest\IngestStepEnum;
use App\Exceptions\Storage\VideoStorageMigrationException;
use App\Models\Video;
use App\Pipelines\Ingest\Context\IngestContext;
use App\Pipelines\Ingest\Step\UploadVideoToDropboxStep;
use App\Repository\VideoRepository;
use App\Services\Contracts\ConfigServiceInterface;
use App\Services\Storage\StorageDiskService;
use App\Services\Upload\UploadService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Mockery\MockInterface;
use Tests\DatabaseTestCase;

/**
 * The step moves new videos to the storage disk set in default_file_system.
 */
final class UploadVideoToDropboxStepTest extends DatabaseTestCase
{
    private UploadVideoToDropboxStep $step;

    private UploadService|MockInterface $uploadService;

    private ConfigServiceInterface|MockInterface $configService;

    private VideoRepository|MockInterface $videoRepository;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/ingest-target-'.Str::uuid());
        Storage::extend('remote-test', static fn ($app, array $config) => Storage::createLocalDriver($config));
        foreach (['dropbox', 'hetzner'] as $disk) {
            config()->set("filesystems.disks.$disk", ['driver' => 'remote-test', 'root' => $this->root.'/'.$disk]);
            Storage::forgetDisk($disk);
        }

        $this->uploadService = Mockery::mock(UploadService::class);
        $this->configService = Mockery::mock(ConfigServiceInterface::class);
        $this->videoRepository = Mockery::mock(VideoRepository::class);

        $this->step = new UploadVideoToDropboxStep(
            $this->uploadService,
            $this->configService,
            $this->videoRepository,
            new StorageDiskService(),
        );
    }

    protected function tearDown(): void
    {
        Storage::build(['driver' => 'local', 'root' => $this->root])->deleteDirectory('');
        Mockery::close();

        parent::tearDown();
    }

    private function target(string $disk): void
    {
        $this->configService
            ->shouldReceive('get')
            ->with(DefaultConfigEntry::DEFAULT_FILE_SYSTEM, 'default', 'local')
            ->andReturn($disk);
    }

    public function testARejectedTransferNeverSwitchesTheDiskOrRemovesTheSource(): void
    {
        \Tests\Support\FailureFilesystemAdapter::register();
        config()->set('filesystems.disks.hetzner', [
            'driver' => 'failure-io', 'root' => $this->root.'/hetzner', 'failure' => 'publish',
        ]);
        Storage::forgetDisk('hetzner');
        Storage::fake('local');
        $video = Video::factory()->create(['disk' => 'local', 'path' => 'source.mp4']);
        Storage::disk('local')->put($video->path, 'original');
        $this->app->make(ConfigServiceInterface::class)->set(
            DefaultConfigEntry::DEFAULT_FILE_SYSTEM,
            'hetzner',
            'default',
            'string'
        );

        try {
            $this->app->make(UploadVideoToDropboxStep::class)->handle(new IngestContext($video));
            self::fail('A rejected transfer must not be accepted.');
        } catch (VideoStorageMigrationException) {
            self::assertSame('local', $video->refresh()->disk);
            self::assertSame('original', Storage::disk('local')->get($video->path));
        }
    }

    public function testItKeepsItsStepNameAndDependencies(): void
    {
        self::assertSame(IngestStepEnum::UploadVideoToDropbox, $this->step->name());
        self::assertSame([IngestStepEnum::LookupAndUpdateVideoHash], $this->step->dependsOn());
    }

    public function testItIsApplicableForAnyConfiguredRemoteTarget(): void
    {
        foreach (['dropbox', 'hetzner'] as $disk) {
            $this->configService = Mockery::mock(ConfigServiceInterface::class);
            $step = new UploadVideoToDropboxStep(
                $this->uploadService,
                $this->configService,
                $this->videoRepository,
                new StorageDiskService()
            );
            $this->target($disk);

            self::assertTrue($step->isApplicable($this->createContext()), $disk.' is a valid target.');
        }
    }

    public function testLocalOrUnknownTargetsLeaveTheVideoWhereItIs(): void
    {
        foreach (['local', 'videos', 'unknown'] as $disk) {
            $this->configService = Mockery::mock(ConfigServiceInterface::class);
            $step = new UploadVideoToDropboxStep(
                $this->uploadService,
                $this->configService,
                $this->videoRepository,
                new StorageDiskService()
            );
            $this->target($disk);

            self::assertFalse($step->isApplicable($this->createContext()), $disk.' must not move the video.');
        }
    }

    public function testItSkipsDuplicatesAndInvalidFilesButRetriesExistingTargetCopies(): void
    {
        $this->target('hetzner');

        self::assertFalse($this->step->isApplicable($this->createContext(isDuplicate: true)));
        self::assertFalse($this->step->isApplicable($this->createContext(isInvalid: true)));
        self::assertFalse($this->step->isApplicable($this->createContext(disk: 'hetzner')));

        Storage::disk('hetzner')->put('videos/test-video.mp4', 'content');
        self::assertTrue($this->step->isApplicable($this->createContext()));
    }

    public function testItReturnsContextUnchangedWhenDuplicate(): void
    {
        $context = $this->createContext(isDuplicate: true);
        $this->uploadService->shouldNotReceive('uploadFile');

        self::assertSame($context, $this->step->handle($context));
    }

    public function testItMovesTheVideoToTheTargetAndDeletesTheSourceWhenSaved(): void
    {
        config()->set('filesystems.disks.videos', ['driver' => 'local', 'root' => $this->root.'/videos']);
        Storage::forgetDisk('videos');
        $this->app->make(ConfigServiceInterface::class)->set(DefaultConfigEntry::DEFAULT_FILE_SYSTEM, 'hetzner');
        $video = Video::factory()->create([
            'disk' => 'videos', 'path' => 'videos/test-video.mp4', 'source_path' => null,
        ]);
        Storage::disk('videos')->put($video->path, 'original video bytes');
        $context = new IngestContext($video);

        $result = $this->app->make(UploadVideoToDropboxStep::class)->handle($context);

        self::assertSame($context, $result);
        self::assertSame('hetzner', $video->refresh()->disk);
        self::assertSame('videos/test-video.mp4', $video->path);
        self::assertSame('original video bytes', Storage::disk('hetzner')->get($video->path));
        self::assertFalse(Storage::disk('videos')->exists($video->path));
    }

    public function testItKeepsBothSourcesAndPersistedAttributesWhenTheDatabaseRejectsTheDiskUpdate(): void
    {
        $context = $this->realVideoContext();
        $video = $context->video;
        $attributes = $video->fresh()->getAttributes();
        $connection = $video->getConnection();
        $trigger = 'reject_video_disk_'.str_replace('-', '', (string) Str::uuid());
        $videoId = (int) $video->getKey();
        $connection->unprepared("CREATE TRIGGER $trigger BEFORE UPDATE OF disk ON videos
            WHEN OLD.id = $videoId AND NEW.disk = 'hetzner'
            BEGIN SELECT RAISE(ABORT, '$trigger'); END");

        try {
            try {
                $this->app->make(UploadVideoToDropboxStep::class)->handle($context);
                self::fail('The database must reject the disk update after copying both versions.');
            } catch (QueryException $exception) {
                self::assertStringContainsString($trigger, $exception->getMessage());
            }

            self::assertSame($attributes, $video->fresh()->getAttributes());
            foreach (['blurred.mp4' => 'blurred', 'original.mp4' => 'original'] as $path => $bytes) {
                self::assertSame($bytes, Storage::disk('videos')->get($path));
                self::assertSame($bytes, Storage::disk('hetzner')->get($path));
            }
        } finally {
            $connection->unprepared("DROP TRIGGER IF EXISTS $trigger");
        }
    }

    public function testBothVersionsMoveTogetherUsingRealStorage(): void
    {
        $context = $this->realVideoContext();
        $step = $this->app->make(UploadVideoToDropboxStep::class);

        $step->handle($context);

        self::assertSame('hetzner', $context->video->refresh()->disk);
        self::assertSame('blurred', Storage::disk('hetzner')->get('blurred.mp4'));
        self::assertSame('original', Storage::disk('hetzner')->get('original.mp4'));
        self::assertFalse(Storage::disk('videos')->exists('blurred.mp4'));
        self::assertFalse(Storage::disk('videos')->exists('original.mp4'));
        $step->handle($context);
        self::assertSame('original', Storage::disk('hetzner')->get('original.mp4'));
    }

    public function testMissingOriginalKeepsSourceFilesAndRetryCompletesBothCopies(): void
    {
        $context = $this->realVideoContext();
        Storage::disk('videos')->delete('original.mp4');
        $step = $this->app->make(UploadVideoToDropboxStep::class);

        try {
            $step->handle($context);
            self::fail('A missing original must prevent switching storage.');
        } catch (VideoStorageMigrationException) {
            self::assertSame('videos', $context->video->refresh()->disk);
            self::assertTrue(Storage::disk('videos')->exists('blurred.mp4'));
        }

        Storage::disk('videos')->put('original.mp4', 'original');
        self::assertTrue($step->isApplicable($context));
        $step->handle($context);

        self::assertSame('hetzner', $context->video->refresh()->disk);
        self::assertSame('original', Storage::disk('hetzner')->get('original.mp4'));
    }

    public function testFailedOriginalUploadKeepsBothSourceFiles(): void
    {
        $context = $this->realVideoContext();
        Storage::disk('hetzner')->put('original.mp4/blocker', 'directory blocks file writes');
        $step = $this->app->make(UploadVideoToDropboxStep::class);

        try {
            $step->handle($context);
            self::fail('A failed original upload must prevent switching.');
        } catch (VideoStorageMigrationException) {
            self::assertSame('videos', $context->video->refresh()->disk);
            self::assertSame('original', Storage::disk('videos')->get('original.mp4'));
            self::assertSame('blurred', Storage::disk('videos')->get('blurred.mp4'));
        }
    }

    private function realVideoContext(): IngestContext
    {
        config()->set('filesystems.disks.videos', ['driver' => 'local', 'root' => $this->root.'/videos']);
        Storage::forgetDisk('videos');
        $this->app->make(ConfigServiceInterface::class)->set(DefaultConfigEntry::DEFAULT_FILE_SYSTEM, 'hetzner');
        Storage::disk('videos')->put('blurred.mp4', 'blurred');
        Storage::disk('videos')->put('original.mp4', 'original');

        return new IngestContext(Video::factory()->create([
            'disk' => 'videos', 'path' => 'blurred.mp4', 'source_path' => 'original.mp4',
        ]));
    }

    private function createContext(
        string $path = 'videos/test-video.mp4',
        string $disk = 'videos',
        bool $isDuplicate = false,
        bool $isInvalid = false,
        ?Filesystem $sourceDisk = null,
    ): IngestContext {
        $video = Mockery::mock(Video::class)->makePartial();
        $video->path = $path;
        $video->disk = $disk;
        $video->clips = collect();

        $sourceDisk ??= Mockery::mock(Filesystem::class);
        $video->shouldReceive('getDisk')->andReturn($sourceDisk);

        return new IngestContext(video: $video, isDuplicate: $isDuplicate, isInvalid: $isInvalid);
    }
}
