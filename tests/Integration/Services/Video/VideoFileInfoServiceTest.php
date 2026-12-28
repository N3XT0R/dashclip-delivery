<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Video;

use App\Services\Video\Quality\VideoFileInfoService;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Exception\ProcessTimedOutException as SymfonyTimeout;
use Symfony\Component\Process\Process as SymfonyProcess;
use Tests\TestCase;

final class VideoFileInfoServiceTest extends TestCase
{
    public function testReadsARealFile(): void
    {
        $path = sys_get_temp_dir() . '/info-' . uniqid() . '.mp4';
        Process::run([
            config('laravel-ffmpeg.ffmpeg.binaries'), '-v', 'error',
            '-f', 'lavfi', '-i', 'testsrc=size=320x180:rate=25:duration=1', '-pix_fmt', 'yuv420p', $path,
        ])->throw();

        try {
            $info = $this->app->make(VideoFileInfoService::class)->read($path);
        } finally {
            unlink($path);
        }

        self::assertSame([320, 180, 180, 25.0, 1.0], [
            $info?->width,
            $info?->height,
            $info?->resolution(),
            $info?->framesPerSecond,
            $info?->seconds,
        ]);
    }

    /**
     * @param array<string, mixed> $stream
     * @param array{int, int, float|null}|null $expected
     */
    #[DataProvider('streams')]
    public function testInterpretsTheStream(array $stream, ?array $expected): void
    {
        Process::fake(['*' => Process::result(json_encode(['streams' => [$stream]], JSON_THROW_ON_ERROR))]);

        $info = $this->app->make(VideoFileInfoService::class)->read('/tmp/video.mp4');

        self::assertSame(
            $expected,
            $info === null ? null : [$info->width, $info->height, $info->framesPerSecond],
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array{int, int, float|null}|null}>
     */
    public static function streams(): iterable
    {
        $hd = ['width' => 1920, 'height' => 1080];

        yield 'fractional rate' => [[...$hd, 'avg_frame_rate' => '30000/1001'], [1920, 1080, 29.97]];
        yield 'unknown rate' => [[...$hd, 'avg_frame_rate' => '0/0'], [1920, 1080, null]];
        yield 'upright phone video' => [
            [...$hd, 'avg_frame_rate' => '30/1', 'side_data_list' => [['rotation' => -90]]],
            [1080, 1920, 30.0],
        ];
        yield 'no picture' => [[], null];
    }

    public function testAnUnreadableFileHasNoFacts(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'moov atom not found', exitCode: 1)]);

        self::assertNull($this->app->make(VideoFileInfoService::class)->read('/tmp/video.mp4'));
    }

    public function testAFileThatTakesTooLongHasNoFacts(): void
    {
        Process::fake(static fn () => throw new ProcessTimedOutException(
            new SymfonyTimeout(new SymfonyProcess(['ffprobe']), SymfonyTimeout::TYPE_GENERAL),
            Process::result(),
        ));

        self::assertNull($this->app->make(VideoFileInfoService::class)->read('/tmp/video.mp4'));
    }
}
