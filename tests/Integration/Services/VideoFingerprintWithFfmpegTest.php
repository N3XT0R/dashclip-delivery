<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Services\Video\Similarity\VideoFingerprintService;
use App\Services\Video\Similarity\VideoSimilarityService;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Runs the real ffmpeg binary: a re-encoded copy must match its source, other footage must not.
 */
final class VideoFingerprintWithFfmpegTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/fingerprint-'.uniqid();
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory.'/*') ?: []);
        rmdir($this->directory);

        parent::tearDown();
    }

    public function testReEncodedCopyMatchesAndOtherFootageDoesNot(): void
    {
        $source = $this->render('mandelbrot=size=320x180:rate=10', 'source.mp4');
        $copy = $this->directory.'/copy.mp4';
        Process::run([config('laravel-ffmpeg.ffmpeg.binaries'), '-v', 'error', '-i', $source, '-vf', 'scale=160:90', '-crf', '38', $copy])->throw();
        $other = $this->render('life=size=320x180:rate=10:mold=10:ratio=0.2', 'other.mp4');

        $fingerprints = new VideoFingerprintService();
        $similarity = new VideoSimilarityService();
        $sourcePrint = $fingerprints->fingerprint($source);

        self::assertCount(8, $sourcePrint);
        self::assertGreaterThanOrEqual(0.8, $similarity->score($sourcePrint, $fingerprints->fingerprint($copy)));
        self::assertLessThan(0.8, $similarity->score($sourcePrint, $fingerprints->fingerprint($other)));
    }

    private function render(string $source, string $name): string
    {
        $path = $this->directory.'/'.$name;
        Process::run([config('laravel-ffmpeg.ffmpeg.binaries'), '-v', 'error', '-f', 'lavfi', '-i', $source, '-t', '8', '-pix_fmt', 'yuv420p', $path])->throw();

        return $path;
    }
}
