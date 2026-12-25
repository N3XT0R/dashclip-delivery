<?php

declare(strict_types=1);

namespace Tests\Integration\Console;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

final class VideoSimilarityTrialCommandTest extends TestCase
{
    public function testComparesEveryPairAndPrintsScoresAndTimings(): void
    {
        $frames = '';
        foreach (range(1, 5) as $index) {
            $frames .= substr(hash('sha512', 'frame-'.$index, true).hash('sha512', 'more-'.$index, true), 0, 72);
        }
        Process::fake(['*' => Process::result(output: $frames)]);

        $this->artisan('videos:similarity-trial', ['files' => ['/samples/a.mp4', '/samples/b.mp4', '/samples/c.mp4']])
            ->expectsOutputToContain('a.mp4: 5 frames in')
            ->expectsOutputToContain('| a.mp4 | b.mp4  | 1.000 | match')
            ->expectsOutputToContain('| a.mp4 | c.mp4  | 1.000 | match')
            ->expectsOutputToContain('| b.mp4 | c.mp4  | 1.000 | match')
            ->assertSuccessful();
    }

    public function testStopsAtTheFirstUnreadableFile(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'No such file', exitCode: 1)]);

        $this->artisan('videos:similarity-trial', ['files' => ['/samples/missing.mp4']])
            ->expectsOutputToContain('missing.mp4: Frames could not be read: No such file')
            ->assertFailed();
    }
}
