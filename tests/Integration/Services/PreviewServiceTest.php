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

    public function testGeneratePreviewForClipMapsConfiguredAudioFilterAndValuelessFlags(): void
    {
        Cfg::set('ffmpeg_video_args', json_encode([
            '-movflags' => '+faststart',
            '-af' => 'volume=1.0',
            '-shortest' => '',
        ]), 'ffmpeg', 'json');
        $clip = $this->clipOnFixtureDiskReportingSize(fn () => 1024);

        $previewPath = $this->previewService->generatePreviewForClip($clip, Storage::disk('preview_disk'));

        $this->assertGreaterThan(0, Storage::disk('preview_disk')->size($previewPath));
    }

    public function testGeneratePreviewForClipThrowsPreviewGenerationExceptionForUnsupportedArgument(): void
    {
        // laravel-ffmpeg 9 only accepts its curated option list; -vcodec is not part of it.
        Cfg::set('ffmpeg_video_args', json_encode(['-vcodec' => 'libx264']), 'ffmpeg', 'json');
        $clip = $this->clipOnFixtureDiskReportingSize(fn () => 1024);

        $this->expectException(PreviewGenerationException::class);

        $this->previewService->generatePreviewForClip($clip, Storage::disk('preview_disk'));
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
