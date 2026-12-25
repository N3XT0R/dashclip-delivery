<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Services\Video\Scene\SceneSuggestionService;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Runs the real ffmpeg binary on a video with one hard cut.
 */
final class SceneSuggestionWithFfmpegTest extends TestCase
{
    public function testHardCutIsSuggestedWithSomeSecondsAround(): void
    {
        $path = sys_get_temp_dir().'/scene-'.uniqid().'.mp4';
        Process::run([
            config('laravel-ffmpeg.ffmpeg.binaries'), '-v', 'error',
            '-f', 'lavfi', '-i', 'color=c=black:size=160x90:rate=10:duration=20',
            '-f', 'lavfi', '-i', 'testsrc=size=160x90:rate=10:duration=20',
            '-filter_complex', '[0:v][1:v]concat=n=2:v=1[v]', '-map', '[v]', '-pix_fmt', 'yuv420p', $path,
        ])->throw();

        try {
            $suggestions = (new SceneSuggestionService())->suggest($path, 40);
        } finally {
            unlink($path);
        }

        self::assertNotEmpty($suggestions);
        self::assertSame(15, $suggestions[0]->start);
        self::assertSame(30, $suggestions[0]->end);
    }
}
