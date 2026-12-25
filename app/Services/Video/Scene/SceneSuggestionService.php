<?php

declare(strict_types=1);

namespace App\Services\Video\Scene;

use App\DTO\Video\SceneSuggestionDto;
use App\Exceptions\Video\SceneAnalysisException;
use Illuminate\Support\Facades\Process;

/**
 * Proposes clip ranges for long recordings: moments where the picture changes abruptly (a hard
 * brake, a swerve, a cut) get a range starting shortly before and ending a while after them.
 * A proposal never changes the video; the submitter decides.
 */
class SceneSuggestionService
{
    /** Picture change from which a moment counts, between 0 and 1. */
    public const float SCENE_THRESHOLD = 0.3;

    public const int SECONDS_BEFORE = 5;
    public const int SECONDS_AFTER = 10;
    public const int MAX_SUGGESTIONS = 5;
    public const int TIMEOUT_SECONDS = 120;

    /** Frames per second looked at; enough for abrupt changes, cheap on long recordings. */
    private const int ANALYSIS_FPS = 5;

    /**
     * @param string $absolutePath local path of the video file
     * @param int $durationSeconds length of the video
     * @return list<SceneSuggestionDto> strongest first
     * @throws SceneAnalysisException when ffmpeg fails or runs too long
     */
    public function suggest(string $absolutePath, int $durationSeconds): array
    {
        $result = Process::timeout(self::TIMEOUT_SECONDS)->run([
            (string) config('laravel-ffmpeg.ffmpeg.binaries', 'ffmpeg'),
            '-hide_banner',
            '-nostats',
            '-nostdin',
            '-i', $absolutePath,
            '-an',
            '-vf', sprintf('fps=%d,scale=320:-2,select=gt(scene\,%s),metadata=print:key=lavfi.scene_score', self::ANALYSIS_FPS, self::SCENE_THRESHOLD),
            '-f', 'null',
            '-',
        ]);

        if ($result->failed()) {
            throw new SceneAnalysisException('Scene analysis failed: '.trim(substr($result->errorOutput(), -500)));
        }

        return $this->rangesAround($this->changes($result->errorOutput()), $durationSeconds);
    }

    /**
     * @param string $log ffmpeg log with metadata lines
     * @return array<string, float> score by second, as string keys to keep fractions
     */
    public function changes(string $log): array
    {
        preg_match_all('/pts_time:([\d.]+)[^\n]*\n[^\n]*lavfi\.scene_score=([\d.]+)/', $log, $matches, PREG_SET_ORDER);

        $changes = [];
        foreach ($matches as [, $time, $score]) {
            $changes[$time] = (float) $score;
        }

        return $changes;
    }

    /**
     * Turns change moments into ranges, merges overlapping ones and keeps the strongest.
     *
     * @param array<string, float> $changes score by second
     * @param int $durationSeconds length of the video
     * @return list<SceneSuggestionDto>
     */
    public function rangesAround(array $changes, int $durationSeconds): array
    {
        ksort($changes, SORT_NUMERIC);
        $ranges = [];

        foreach ($changes as $time => $score) {
            $start = max(0, (int) floor((float) $time) - self::SECONDS_BEFORE);
            $end = min($durationSeconds, (int) ceil((float) $time) + self::SECONDS_AFTER);
            $last = array_key_last($ranges);

            if ($last !== null && $start <= $ranges[$last]->end) {
                $ranges[$last] = new SceneSuggestionDto($ranges[$last]->start, max($end, $ranges[$last]->end), max($score, $ranges[$last]->score));

                continue;
            }

            if ($end > $start) {
                $ranges[] = new SceneSuggestionDto($start, $end, $score);
            }
        }

        usort($ranges, static fn (SceneSuggestionDto $a, SceneSuggestionDto $b): int => $b->score <=> $a->score);

        return array_slice($ranges, 0, self::MAX_SUGGESTIONS);
    }
}
