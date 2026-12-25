<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Video\Scene;

use App\DTO\Video\SceneSuggestionDto;
use App\Exceptions\Video\SceneAnalysisException;
use App\Services\Video\Scene\SceneSuggestionService;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

final class SceneSuggestionServiceTest extends TestCase
{
    private const string LOG = <<<'LOG'
        Input #0, mov,mp4,m4a,3gp,3g2,mj2, from 'clip.mp4':
        [Parsed_metadata_3 @ 0x7f55d0010fc0] frame:0    pts:52     pts_time:10.4
        [Parsed_metadata_3 @ 0x7f55d0010fc0] lavfi.scene_score=0.412000
        [Parsed_metadata_3 @ 0x7f55d0010fc0] frame:1    pts:61     pts_time:12.2
        [Parsed_metadata_3 @ 0x7f55d0010fc0] lavfi.scene_score=0.730000
        [Parsed_metadata_3 @ 0x7f55d0010fc0] frame:2    pts:300    pts_time:60
        [Parsed_metadata_3 @ 0x7f55d0010fc0] lavfi.scene_score=0.350000
        [out#0/null @ 0x556f8952ce00] video:1KiB audio:0KiB
        LOG;

    public function testReadsTimeAndStrengthOfEveryPictureChange(): void
    {
        $this->assertSame(['10.4' => 0.412, '12.2' => 0.73, '60' => 0.35], (new SceneSuggestionService())->changes(self::LOG));
    }

    public function testChangesCloseTogetherBecomeOneRangeAndTheStrongestComesFirst(): void
    {
        $ranges = (new SceneSuggestionService())->rangesAround(['60' => 0.35, '10.4' => 0.412, '12.2' => 0.73], 65);

        $this->assertEquals([
            new SceneSuggestionDto(5, 23, 0.73),
            new SceneSuggestionDto(55, 65, 0.35),
        ], $ranges);
    }

    public function testRangesStayInsideTheVideoAndAreLimited(): void
    {
        $service = new SceneSuggestionService();
        $changes = [];
        foreach (range(0, 9) as $index) {
            $changes[(string) ($index * 30 + 2)] = 0.3 + $index / 100;
        }

        $ranges = $service->rangesAround($changes, 280);

        $this->assertCount(SceneSuggestionService::MAX_SUGGESTIONS, $ranges);
        $this->assertSame(['start' => 267, 'end' => 280, 'score' => 0.39], $ranges[0]->toArray());
        $this->assertSame([], $service->rangesAround(['30' => 0.5], 20));
        $this->assertSame(0, $service->rangesAround(['2' => 0.5], 20)[0]->start);
    }

    public function testAnalysesTheFileWithFfmpegAndReturnsSuggestions(): void
    {
        config(['laravel-ffmpeg.ffmpeg.binaries' => '/opt/ffmpeg/bin/ffmpeg']);
        Process::fake(['*' => Process::result(errorOutput: self::LOG)]);

        $suggestions = (new SceneSuggestionService())->suggest('/uploads/clip.mp4', 65);

        $this->assertSame([5, 55], array_map(static fn (SceneSuggestionDto $suggestion): int => $suggestion->start, $suggestions));
        Process::assertRan(static fn (PendingProcess $process): bool => $process->command[0] === '/opt/ffmpeg/bin/ffmpeg'
            && in_array('/uploads/clip.mp4', $process->command, true)
            && in_array('fps=5,scale=320:-2,select=gt(scene\,0.3),metadata=print:key=lavfi.scene_score', $process->command, true)
            && $process->timeout === SceneSuggestionService::TIMEOUT_SECONDS);
    }

    public function testFailedAnalysisIsReported(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'moov atom not found', exitCode: 1)]);

        $this->expectException(SceneAnalysisException::class);
        $this->expectExceptionMessage('moov atom not found');

        (new SceneSuggestionService())->suggest('/uploads/broken.mp4', 65);
    }
}
