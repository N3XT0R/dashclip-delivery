<?php

declare(strict_types=1);

namespace Tests\Characterization\Console\Commands\VideoProcessing;

use App\Enum\ProcessingStatusEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Models\Video;
use App\Repository\VideoRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\DatabaseTestCase;

/**
 * Characterizes which videos each status based requeue command picks up, before they share their query (ADR 0023).
 */
final class RequeueStaleVideosCommandsTest extends DatabaseTestCase
{
    /**
     * @return array<string, array{string, ProcessingStatusEnum, int, string}>
     */
    public static function commands(): array
    {
        return [
            'failed' => [
                'video-processing:requeue-failed',
                ProcessingStatusEnum::Failed,
                60,
                'Error requeuing failed videos',
            ],
            'never ran' => [
                'video-processing:requeue-never-ran',
                ProcessingStatusEnum::Pending,
                360,
                'Error requeuing never ran videos',
            ],
            'stale running' => [
                'video-processing:requeue-stale-running',
                ProcessingStatusEnum::Running,
                120,
                'Error requeuing stale running videos',
            ],
        ];
    }

    #[DataProvider('commands')]
    public function testRequeuesOnlyVideosOfItsStatusThatReachedTheAgeLimit(
        string $command,
        ProcessingStatusEnum $status,
        int $minutes,
        string $message,
    ): void {
        Carbon::setTestNow('2026-12-16 12:00:00');
        Event::fake([VideoQueuedForIngest::class]);
        Storage::fake('local');
        $otherStatus = $status === ProcessingStatusEnum::Failed
            ? ProcessingStatusEnum::Pending
            : ProcessingStatusEnum::Failed;
        $atLimit = $this->videoWith($status, now()->subMinutes($minutes));
        $this->videoWith($status, now()->subMinutes($minutes - 1));
        $this->videoWith($otherStatus, now()->subMinutes($minutes + 60));

        $this->artisan($command)->assertExitCode(0);

        Event::assertDispatchedTimes(VideoQueuedForIngest::class, 1);
        Event::assertDispatched(
            VideoQueuedForIngest::class,
            fn (VideoQueuedForIngest $event): bool => $event->video->is($atLimit)
        );
    }

    #[DataProvider('commands')]
    public function testLogsItsOwnMessageAndFailsWhenLoadingTheVideosFails(
        string $command,
        ProcessingStatusEnum $status,
        int $minutes,
        string $message,
    ): void {
        $exception = new RuntimeException('database unavailable');
        $repository = Mockery::mock(VideoRepository::class);
        $repository->shouldReceive('getLazyForRequeue')->once()->andThrow($exception);
        $this->app->instance(VideoRepository::class, $repository);
        Log::shouldReceive('error')->once()->with($message, ['exception' => $exception]);

        $this->artisan($command)->assertExitCode(1);
    }

    private function videoWith(ProcessingStatusEnum $status, Carbon $updatedAt): Video
    {
        $video = Video::factory()->create([
            'disk' => 'local',
            'path' => 'videos/'.fake()->uuid().'.mp4',
            'processing_status' => $status,
        ]);
        Storage::disk('local')->put($video->getAttribute('path'), 'content');
        $video->forceFill(['updated_at' => $updatedAt])->saveQuietly();

        return $video;
    }
}
