<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Ingest;

use App\Enum\Ingest\IngestRetryStateEnum;
use App\Enum\ProcessingStatusEnum;
use App\Exceptions\IO\VideoFileNotFoundException;
use App\Models\Video;
use App\Services\Ingest\IngestRetryPolicy;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\DatabaseTestCase;

final class IngestRetryPolicyTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function delays(): array
    {
        return [
            'not started' => [0, 60],
            'first attempt' => [1, 60],
            'second attempt' => [2, 120],
            'fourth attempt' => [4, 480],
        ];
    }

    #[DataProvider('delays')]
    public function testTheWaitDoublesWithEveryAttempt(int $attempts, int $minutes): void
    {
        $policy = $this->app->make(IngestRetryPolicy::class);

        self::assertSame($minutes, $policy->delayMinutes($this->failedVideo($attempts, minutesAgo: 0)));
        self::assertFalse($policy->mayRequeue($this->failedVideo($attempts, minutesAgo: $minutes - 1), now()));
        self::assertTrue($policy->mayRequeue($this->failedVideo($attempts, minutesAgo: $minutes), now()));
    }

    public function testAStepWithoutAttemptsLeftIsExhausted(): void
    {
        $policy = $this->app->make(IngestRetryPolicy::class);
        $video = $this->failedVideo(IngestRetryPolicy::MAX_ATTEMPTS, minutesAgo: 100000);

        self::assertSame(IngestRetryStateEnum::EXHAUSTED, $policy->stateOf($video));
        self::assertFalse($policy->mayRequeue($video, now()));
    }

    public function testAMissingFileIsAPermanentFailure(): void
    {
        $policy = $this->app->make(IngestRetryPolicy::class);
        $video = $this->failedVideo(1, minutesAgo: 600, errorType: VideoFileNotFoundException::class);

        self::assertSame(IngestRetryStateEnum::PERMANENT, $policy->stateOf($video));
        self::assertFalse($policy->mayRequeue($video, now()));
    }

    public function testAStuckRunIsRequeuedUntilItsStepHasNoAttemptsLeft(): void
    {
        $policy = $this->app->make(IngestRetryPolicy::class);
        $running = static fn (int $attempts): Video => Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Running,
            'meta' => ['ingest' => [
                'current_step' => 'generate_preview_for_clips',
                'steps' => ['generate_preview_for_clips' => ['status' => 'running', 'attempts' => $attempts]],
            ]],
        ]);

        self::assertTrue($policy->mayRequeue($running(IngestRetryPolicy::MAX_ATTEMPTS - 1), now()));
        self::assertFalse($policy->mayRequeue($running(IngestRetryPolicy::MAX_ATTEMPTS), now()));
        self::assertSame(IngestRetryStateEnum::RETRYABLE, $policy->stateOf(Video::factory()->create(['meta' => null])));
    }

    private function failedVideo(int $attempts, int $minutesAgo, string $errorType = RuntimeException::class): Video
    {
        $video = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Failed,
            'meta' => ['ingest' => [
                'current_step' => 'upload_video_to_dropbox',
                'steps' => ['upload_video_to_dropbox' => [
                    'status' => 'failed',
                    'attempts' => $attempts,
                    'error' => ['message' => 'timeout', 'type' => $errorType],
                ]],
            ]],
        ]);
        $video->forceFill(['updated_at' => now()->subMinutes($minutesAgo)])->saveQuietly();

        return $video;
    }
}
