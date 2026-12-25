<?php

declare(strict_types=1);

namespace Tests\Integration\Pipelines\Step;

use App\Enum\Ingest\IngestStepEnum;
use App\Enum\Video\VideoSimilarityStatusEnum;
use App\Models\Video;
use App\Models\VideoFingerprint;
use App\Models\VideoSimilarityMatch;
use App\Pipelines\Ingest\Context\IngestContext;
use App\Pipelines\Ingest\Step\DetectSimilarVideosStep;
use App\Services\Video\Similarity\VideoFingerprintService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;

final class DetectSimilarVideosStepTest extends DatabaseTestCase
{
    private DetectSimilarVideosStep $step;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->step = $this->app->make(DetectSimilarVideosStep::class);
    }

    public function testRunsAfterTheChecksumBeforePreviewsAndUpload(): void
    {
        $order = IngestStepEnum::order();

        self::assertSame(IngestStepEnum::DetectSimilarVideos, $this->step->name());
        self::assertSame([IngestStepEnum::LookupAndUpdateVideoHash], $this->step->dependsOn());
        self::assertSame(IngestStepEnum::DetectSimilarVideos, $order[array_search(IngestStepEnum::LookupAndUpdateVideoHash, $order, true) + 1]);
    }

    public function testOnlyNewLocalVideosWithoutFingerprintAreChecked(): void
    {
        $local = Video::factory()->create(['disk' => 'local']);
        $remote = Video::factory()->create(['disk' => 's3']);
        $done = Video::factory()->create(['disk' => 'local']);
        VideoFingerprint::factory()->for($done)->create();

        self::assertTrue($this->step->isApplicable(new IngestContext(video: $local)));
        self::assertFalse($this->step->isApplicable(new IngestContext(video: $local, isDuplicate: true)));
        self::assertFalse($this->step->isApplicable(new IngestContext(video: $local, isInvalid: true)));
        self::assertFalse($this->step->isApplicable(new IngestContext(video: $remote)));
        self::assertFalse($this->step->isApplicable(new IngestContext(video: $done)));
    }

    public function testEarlierVideoWithTheSameFramesIsOfferedForReview(): void
    {
        $frames = $this->rawFrames(6);
        Process::fake(['*' => Process::result(output: $frames)]);
        $earlier = Video::factory()->create();
        $hashes = $this->app->make(VideoFingerprintService::class)->hashFrames($frames);
        VideoFingerprint::factory()->for($earlier)->create(['frames' => $hashes]);
        VideoFingerprint::factory()->create();
        $video = Video::factory()->create(['disk' => 'local', 'path' => 'videos/new.mp4']);

        $context = $this->step->handle(new IngestContext(video: $video));

        self::assertSame($video, $context->video);
        self::assertSame($hashes, VideoFingerprint::query()->where('video_id', $video->getKey())->sole()->frames);
        $match = VideoSimilarityMatch::query()->sole();
        self::assertTrue($match->video->is($video));
        self::assertTrue($match->similarVideo->is($earlier));
        self::assertSame(1.0, $match->score);
        self::assertSame(VideoSimilarityStatusEnum::OPEN, $match->status);
        Process::assertRan(static fn ($process): bool => in_array(Storage::disk('local')->path('videos/new.mp4'), $process->command, true));
    }

    public function testUnreadableFileIsLoggedAndTheIngestContinues(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'moov atom not found', exitCode: 1)]);
        Log::spy();
        $video = Video::factory()->create(['disk' => 'local']);

        $context = $this->step->handle(new IngestContext(video: $video));

        self::assertFalse($context->isInvalid);
        self::assertSame(0, VideoFingerprint::query()->count());
        Log::shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'Similarity check skipped' && $context['video_id'] === $video->getKey()
        );
    }

    /**
     * Raw 9x8 grey frames with different, informative patterns.
     */
    private function rawFrames(int $count): string
    {
        $raw = '';
        for ($frame = 1; $frame <= $count; $frame++) {
            $raw .= substr(hash('sha512', 'frame-'.$frame, true).hash('sha512', 'more-'.$frame, true), 0, 72);
        }

        return $raw;
    }
}
