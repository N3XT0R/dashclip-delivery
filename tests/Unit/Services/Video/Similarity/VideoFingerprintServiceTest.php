<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Video\Similarity;

use App\Exceptions\Video\VideoFingerprintException;
use App\Services\Video\Similarity\VideoFingerprintService;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

final class VideoFingerprintServiceTest extends TestCase
{
    public function testDifferenceHashSetsABitWhereThePixelIsDarkerThanItsRightNeighbour(): void
    {
        $rising = implode('', array_map('chr', range(0, 8)));
        $falling = implode('', array_map('chr', range(8, 0, -1)));
        $frame = str_repeat($rising, 4).str_repeat($falling, 4);

        $hashes = (new VideoFingerprintService())->hashFrames($frame.$frame.'tail');

        $this->assertSame(['ffffffff00000000', 'ffffffff00000000'], $hashes);
    }

    public function testFramesAreReadWithFfmpegAtOneFramePerSecond(): void
    {
        $frame = str_repeat(implode('', array_map('chr', range(0, 8))), 8);
        config(['laravel-ffmpeg.ffmpeg.binaries' => '/opt/ffmpeg/bin/ffmpeg']);
        Process::fake(['*' => Process::result(output: $frame.$frame)]);

        $hashes = (new VideoFingerprintService())->fingerprint('/videos/clip.mp4');

        $this->assertSame(['ffffffffffffffff', 'ffffffffffffffff'], $hashes);
        Process::assertRan(static fn (PendingProcess $process): bool => $process->command[0] === '/opt/ffmpeg/bin/ffmpeg'
            && in_array('/videos/clip.mp4', $process->command, true)
            && in_array('fps=1/1,scale=9:8:flags=area,format=gray', $process->command, true)
            && in_array('180', $process->command, true));
    }

    public function testUnreadableFileIsReported(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'Invalid data found', exitCode: 1)]);

        $this->expectException(VideoFingerprintException::class);
        $this->expectExceptionMessage('Invalid data found');

        (new VideoFingerprintService())->fingerprint('/videos/broken.mp4');
    }

    public function testVideoWithoutFramesIsReported(): void
    {
        Process::fake(['*' => Process::result(output: '')]);

        $this->expectException(VideoFingerprintException::class);

        (new VideoFingerprintService())->fingerprint('/videos/audio-only.mp4');
    }
}
