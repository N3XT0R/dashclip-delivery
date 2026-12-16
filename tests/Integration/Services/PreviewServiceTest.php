<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Exceptions\InvalidTimeRangeException;
use App\Exceptions\PreviewGenerationException;
use App\Facades\Cfg;
use App\Facades\PathBuilder;
use App\Models\Clip;
use App\Models\Video;
use App\Services\PreviewService;
use Illuminate\Support\Facades\Storage;
use Closure;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\DatabaseTestCase;

class PreviewServiceTest extends DatabaseTestCase
{
    protected PreviewService $previewService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previewService = $this->app->make(PreviewService::class);
    }

    public function testGeneratePreviewByDiskCreatesPreviewSuccessfully(): void
    {
        // prepare input video (real fixture)
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $fixtureVideo = $fixtureDir.'/standalone.mp4';
        $this->assertFileExists($fixtureVideo, 'Fixture video missing: '.$fixtureVideo);

        // use the real local disk from the fixture directory
        $disk = Storage::build([
            'driver' => 'local',
            'root' => $fixtureDir,
        ]);

        // ensure a fresh fake target disk for previews
        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $relativePath = 'standalone.mp4';
        $startSec = 1;
        $endSec = 3;

        // calculate expected SHA-256 hash (like DynamicStorage::getHashForFilePath)
        $expectedHash = hash_file('sha256', $fixtureVideo);
        $sub = substr($expectedHash, 0, 2).'/'.substr($expectedHash, 2, 2);
        $expectedPath = sprintf('previews/%s/%s.mp4', $sub, $expectedHash);

        // act
        $url = $this->previewService->generatePreviewByDisk(
            $disk,
            $relativePath,
            id: null,
            startSec: $startSec,
            endSec: $endSec
        );

        // assert
        $this->assertIsString($url);
        $this->assertStringContainsString($expectedPath, $url, 'Preview URL does not match expected path.');

        // preview file should exist on fake disk
        $previewDisk = Storage::disk('public');
        $this->assertTrue(
            $previewDisk->exists($expectedPath),
            'Expected preview file not found on target disk'
        );

        $size = $previewDisk->size($expectedPath);
        $this->assertGreaterThan(0, $size, 'Generated preview file has zero bytes');
    }

    public function testGeneratePreviewByDiskMapsConfiguredAudioFilterAndValuelessFlags(): void
    {
        Cfg::set('ffmpeg_video_args', json_encode([
            '-movflags' => '+faststart',
            '-af' => 'volume=1.0',
            '-shortest' => '',
        ]), 'ffmpeg', 'json');

        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $disk = Storage::build([
            'driver' => 'local',
            'root' => $fixtureDir,
        ]);

        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $url = $this->previewService->generatePreviewByDisk(
            $disk,
            'standalone.mp4',
            id: 42,
            startSec: 0,
            endSec: 1,
            autoCompression: true
        );

        $previewPath = PathBuilder::forPreview(42, 0, 1);
        $this->assertStringContainsString($previewPath, $url);
        $this->assertGreaterThan(0, Storage::disk('public')->size($previewPath));
    }

    public function testGeneratePreviewByDiskThrowsPreviewGenerationExceptionForUnsupportedArgument(): void
    {
        // laravel-ffmpeg 9 only accepts its curated option list; -vcodec is not part of it.
        Cfg::set('ffmpeg_video_args', json_encode(['-vcodec' => 'libx264']), 'ffmpeg', 'json');

        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $disk = Storage::build([
            'driver' => 'local',
            'root' => $fixtureDir,
        ]);

        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $this->expectException(PreviewGenerationException::class);

        $this->previewService->generatePreviewByDisk(
            $disk,
            'standalone.mp4',
            id: 43,
            startSec: 0,
            endSec: 1
        );
    }

    public function testGeneratePreviewByDiskCreatesPreviewSuccessfullyWithCustomBinary(): void
    {
        //custom config
        $binary = config('laravel-ffmpeg.ffmpeg.binaries');
        Cfg::set('ffmpeg_bin', $binary, 'ffmpeg');

        // prepare input video (real fixture)
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $fixtureVideo = $fixtureDir.'/standalone.mp4';
        $this->assertFileExists($fixtureVideo, 'Fixture video missing: '.$fixtureVideo);

        // use the real local disk from the fixture directory
        $disk = Storage::build([
            'driver' => 'local',
            'root' => $fixtureDir,
        ]);

        // ensure a fresh fake target disk for previews
        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $relativePath = 'standalone.mp4';
        $startSec = 1;
        $endSec = 3;

        // calculate expected SHA-256 hash (like DynamicStorage::getHashForFilePath)
        $expectedHash = hash_file('sha256', $fixtureVideo);
        $sub = substr($expectedHash, 0, 2).'/'.substr($expectedHash, 2, 2);
        $expectedPath = sprintf('previews/%s/%s.mp4', $sub, $expectedHash);

        // act
        $url = $this->previewService->generatePreviewByDisk(
            $disk,
            $relativePath,
            id: null,
            startSec: $startSec,
            endSec: $endSec
        );

        // assert
        $this->assertSame($binary, Cfg::get('ffmpeg_bin', 'ffmpeg', null));
        $this->assertIsString($url);
        $this->assertStringContainsString($expectedPath, $url, 'Preview URL does not match expected path.');

        // preview file should exist on fake disk
        $previewDisk = Storage::disk('public');
        $this->assertTrue(
            $previewDisk->exists($expectedPath),
            'Expected preview file not found on target disk'
        );

        $size = $previewDisk->size($expectedPath);
        $this->assertGreaterThan(0, $size, 'Generated preview file has zero bytes');
    }

    public function testGeneratePreviewByDiskReturnsCachedUrlWhenPreviewExists(): void
    {
        // setup fixture disk
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $fixtureVideo = $fixtureDir.'/standalone.mp4';
        $this->assertFileExists($fixtureVideo, 'Fixture video missing');

        $disk = Storage::build([
            'driver' => 'local',
            'root' => $fixtureDir,
        ]);

        // target disk fake
        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $relativePath = 'standalone.mp4';

        // pre-compute expected path like PathBuilder::forPreviewByHash()
        $hash = hash_file('sha256', $fixtureVideo);
        $sub = substr($hash, 0, 2).'/'.substr($hash, 2, 2);
        $previewPath = sprintf('previews/%s/%s.mp4', $sub, $hash);

        // create a dummy cached preview file
        $cachedContent = 'EXISTING_PREVIEW';
        Storage::disk('public')->put($previewPath, $cachedContent);

        // act
        $url = $this->previewService->generatePreviewByDisk(
            $disk,
            $relativePath,
            id: null,
            startSec: 1,
            endSec: 3
        );

        // assert
        $this->assertIsString($url);
        $this->assertStringContainsString($previewPath, $url);
        $this->assertSame($cachedContent, Storage::disk('public')->get($previewPath));

        // ensure ffmpeg was NOT executed by checking no new files created
        $allFiles = Storage::disk('public')->allFiles();
        $this->assertCount(1, $allFiles, 'Expected only cached preview to exist');
    }

    public function testGeneratePreviewByDiskThrowsPreviewGenerationExceptionOnInvalidInput(): void
    {
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $fixtureFile = $fixtureDir.'/notizen.csv';
        $this->assertFileExists($fixtureFile, 'Fixture CSV missing');

        $disk = Storage::build([
            'driver' => 'local',
            'root' => $fixtureDir,
        ]);

        // fake target disk
        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $relativePath = 'notizen.csv';

        $this->expectException(PreviewGenerationException::class);

        // act — ffmpeg will fail since it's not a video file
        $this->previewService->generatePreviewByDisk(
            $disk,
            $relativePath,
            id: null,
            startSec: 0,
            endSec: 2
        );
    }

    public function testGeneratePreviewByDiskThrowsInvalidTimeRangeExceptionWhenStartAfterEnd(): void
    {
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $fixtureVideo = $fixtureDir.'/standalone.mp4';
        $this->assertFileExists($fixtureVideo, 'Fixture video missing: '.$fixtureVideo);

        // real local source disk
        $disk = Storage::build([
            'driver' => 'local',
            'root' => $fixtureDir,
        ]);

        // fake target disk
        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $relativePath = 'standalone.mp4';
        $startSec = 5;
        $endSec = 1;

        $this->expectException(InvalidTimeRangeException::class);

        // act — should fail immediately before ffmpeg is called
        $this->previewService->generatePreviewByDisk(
            $disk,
            $relativePath,
            id: null,
            startSec: $startSec,
            endSec: $endSec
        );
    }

    public function testGeneratePreviewByDiskUsesIdBasedPathWhenIdAndEndSecProvided(): void
    {
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $fixtureVideo = $fixtureDir . '/standalone.mp4';
        $this->assertFileExists($fixtureVideo);

        $disk = Storage::build(['driver' => 'local', 'root' => $fixtureDir]);

        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $id = 42;
        $startSec = 0;
        $endSec = 2;

        $expectedPath = PathBuilder::forPreview($id, $startSec, $endSec);

        $url = $this->previewService->generatePreviewByDisk(
            $disk,
            'standalone.mp4',
            id: $id,
            startSec: $startSec,
            endSec: $endSec
        );

        $this->assertStringContainsString($expectedPath, $url);
        Storage::disk('public')->assertExists($expectedPath);
    }

    public function testGeneratePreviewByDiskWithNullEndSecCutsFromStartOnly(): void
    {
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $this->assertFileExists($fixtureDir . '/standalone.mp4');

        $disk = Storage::build(['driver' => 'local', 'root' => $fixtureDir]);

        Storage::fake('public');
        config(['preview.default_disk' => 'public']);

        $url = $this->previewService->generatePreviewByDisk(
            $disk,
            'standalone.mp4',
            id: null,
            startSec: 1,
            endSec: null
        );

        $this->assertIsString($url);
        $this->assertNotEmpty($url);
    }

    public function testGeneratePreviewForClipReturnsCachedPathWithoutRerunningFfmpeg(): void
    {
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $this->assertFileExists($fixtureDir . '/standalone.mp4');

        Storage::fake('preview_disk');

        config(['filesystems.disks.fixture' => ['driver' => 'local', 'root' => $fixtureDir]]);

        $video = Video::factory()->create([
            'disk' => 'fixture',
            'path' => 'standalone.mp4',
            'ext' => 'mp4',
        ]);

        $clip = Clip::factory()->range(0, 2)->create([
            'video_id' => $video->getKey(),
        ]);
        $clip->setRelation('video', $video);

        $previewDisk = Storage::disk('preview_disk');
        $previewPath = PathBuilder::forPreviewByClip($clip);

        $previewDisk->put($previewPath, 'CACHED');

        $result = $this->previewService->generatePreviewForClip($clip, $previewDisk, force: false);

        $this->assertSame($previewPath, $result);
        $this->assertSame('CACHED', $previewDisk->get($previewPath));
    }

    public function testGeneratePreviewForClipRegeneratesWhenForced(): void
    {
        $fixtureDir = base_path('tests/Fixtures/Inbox/Videos');
        $this->assertFileExists($fixtureDir . '/standalone.mp4');

        Storage::fake('preview_disk');

        config(['filesystems.disks.fixture' => ['driver' => 'local', 'root' => $fixtureDir]]);

        $video = Video::factory()->create([
            'disk' => 'fixture',
            'path' => 'standalone.mp4',
            'ext' => 'mp4',
        ]);

        $clip = Clip::factory()->range(0, 2)->create([
            'video_id' => $video->getKey(),
        ]);
        $clip->setRelation('video', $video);

        $previewDisk = Storage::disk('preview_disk');
        $previewPath = PathBuilder::forPreviewByClip($clip);

        $previewDisk->put($previewPath, 'OLD');

        $result = $this->previewService->generatePreviewForClip($clip, $previewDisk, force: true);

        $this->assertSame($previewPath, $result);
        $this->assertNotSame('OLD', $previewDisk->get($previewPath));
        $this->assertGreaterThan(0, $previewDisk->size($previewPath));
    }

    public function testGeneratePreviewForClipUsesTheConfiguredFfmpegBinary(): void
    {
        Cfg::set('ffmpeg_bin', '/nonexistent/ffmpeg', 'ffmpeg');
        Storage::fake('preview_disk');
        config(['filesystems.disks.fixture' => [
            'driver' => 'local',
            'root' => base_path('tests/Fixtures/Inbox/Videos'),
        ]]);
        $video = Video::factory()->create(['disk' => 'fixture', 'path' => 'standalone.mp4', 'ext' => 'mp4']);
        $clip = Clip::factory()->range(0, 2)->create(['video_id' => $video->getKey()]);

        try {
            $this->previewService->generatePreviewForClip($clip, Storage::disk('preview_disk'));
            $this->fail('The preview was generated without the configured binary.');
        } catch (PreviewGenerationException) {
            $this->assertSame('/nonexistent/ffmpeg', config('laravel-ffmpeg.ffmpeg.binaries'));
        }
    }

    /**
     * @return array<string, array{array<int|string, string>}>
     */
    public static function videoArgumentsOfLargeSources(): array
    {
        return [
            'without a video filter' => [[]],
            'replacing a configured video filter' => [['-vf' => 'hflip']],
        ];
    }

    /**
     * @param array<int|string, string> $videoArguments
     */
    #[DataProvider('videoArgumentsOfLargeSources')]
    public function testGeneratePreviewForClipHalvesTheResolutionOfLargeSources(array $videoArguments): void
    {
        Cfg::set('ffmpeg_video_args', json_encode($videoArguments), 'ffmpeg', 'json');
        $clip = $this->clipOnFixtureDiskReportingSize(fn () => 301 * 1024 * 1024);

        $previewPath = $this->previewService->generatePreviewForClip($clip, Storage::disk('preview_disk'));

        $this->assertSame([240, 134], $this->videoDimensionsOf(Storage::disk('preview_disk')->path($previewPath)));
    }

    public function testGeneratePreviewForClipKeepsTheResolutionOfSmallSources(): void
    {
        Cfg::set('ffmpeg_video_args', json_encode([]), 'ffmpeg', 'json');
        $clip = $this->clipOnFixtureDiskReportingSize(fn () => 299 * 1024 * 1024);

        $previewPath = $this->previewService->generatePreviewForClip($clip, Storage::disk('preview_disk'));

        $this->assertSame([480, 270], $this->videoDimensionsOf(Storage::disk('preview_disk')->path($previewPath)));
    }

    public function testGeneratePreviewForClipFallsBackToTheConfiguredArgumentsWhenTheSizeIsUnknown(): void
    {
        Cfg::set('ffmpeg_video_args', json_encode(['-shortest']), 'ffmpeg', 'json');
        $clip = $this->clipOnFixtureDiskReportingSize(fn () => throw new RuntimeException('size unavailable'));
        Log::spy();

        $previewPath = $this->previewService->generatePreviewForClip($clip, Storage::disk('preview_disk'));

        $this->assertGreaterThan(0, Storage::disk('preview_disk')->size($previewPath));
        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(fn (string $message): bool => str_starts_with($message, 'Adaptive compression failed'));
    }

    public function testGeneratePreviewForClipThrowsInvalidTimeRangeForBadRange(): void
    {
        Storage::fake('preview_disk');
        Storage::fake('local');

        $video = Video::factory()->create(['disk' => 'local', 'path' => 'video.mp4', 'ext' => 'mp4']);
        $clip = Clip::factory()->create([
            'video_id' => $video->getKey(),
            'start_sec' => 10,
            'end_sec' => 5,
        ]);
        $clip->setRelation('video', $video);

        $this->expectException(InvalidTimeRangeException::class);

        $this->previewService->generatePreviewForClip($clip, Storage::disk('preview_disk'));
    }

    public function testExistsPreviewForClipReturnsFalseWhenPreviewNotPresent(): void
    {
        Storage::fake('preview_disk');

        $video = Video::factory()->create(['ext' => 'mp4']);
        $clip = Clip::factory()->range(0, 5)->create(['video_id' => $video->getKey()]);
        $clip->setRelation('video', $video);

        $result = $this->previewService->existsPreviewForClip($clip, Storage::disk('preview_disk'));

        $this->assertFalse($result);
    }

    public function testExistsPreviewForClipReturnsTrueWhenPreviewPresent(): void
    {
        Storage::fake('preview_disk');

        $video = Video::factory()->create(['ext' => 'mp4']);
        $clip = Clip::factory()->range(0, 5)->create(['video_id' => $video->getKey()]);
        $clip->setRelation('video', $video);

        $previewPath = PathBuilder::forPreviewByClip($clip);
        Storage::disk('preview_disk')->put($previewPath, 'preview-data');

        $result = $this->previewService->existsPreviewForClip($clip, Storage::disk('preview_disk'));

        $this->assertTrue($result);
    }

    /**
     * A clip of the fixture video whose disk reports the given size when it is first asked, which is
     * the compression decision, and the real size afterwards, when the file is copied for conversion.
     *
     * @param Closure(): int $size Returns the size in bytes or throws.
     */
    private function clipOnFixtureDiskReportingSize(Closure $size): Clip
    {
        $fixtureDisk = Storage::build(['driver' => 'local', 'root' => base_path('tests/Fixtures/Inbox/Videos')]);
        $disk = Mockery::mock(
            FilesystemAdapter::class,
            [$fixtureDisk->getDriver(), $fixtureDisk->getAdapter(), $fixtureDisk->getConfig()]
        )->makePartial();
        $disk->shouldReceive('size')->with('standalone.mp4')->once()->andReturnUsing($size);
        $disk->shouldReceive('size')->with('standalone.mp4')->andReturn($fixtureDisk->size('standalone.mp4'));
        Storage::set('fixture', $disk);
        Storage::fake('preview_disk');
        $video = Video::factory()->create(['disk' => 'fixture', 'path' => 'standalone.mp4', 'ext' => 'mp4']);

        return Clip::factory()->range(0, 1)->create(['video_id' => $video->getKey()]);
    }

    /**
     * @return array{int, int}
     */
    private function videoDimensionsOf(string $path): array
    {
        $result = Process::run([
            config('laravel-ffmpeg.ffprobe.binaries'),
            '-v', 'error',
            '-select_streams', 'v:0',
            '-show_entries', 'stream=width,height',
            '-of', 'csv=p=0',
            $path,
        ])->throw();

        return array_map(intval(...), explode(',', trim($result->output())));
    }
}
