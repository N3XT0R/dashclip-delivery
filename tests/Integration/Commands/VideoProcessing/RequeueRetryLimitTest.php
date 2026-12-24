<?php

declare(strict_types=1);

namespace Tests\Integration\Commands\VideoProcessing;

use App\Enum\ProcessingStatusEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Models\Video;
use App\Services\Ingest\IngestRetryPolicy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;

final class RequeueRetryLimitTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 12:00:00');
        Storage::fake('local');
        Event::fake([VideoQueuedForIngest::class]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testFailedVideosWaitLongerAfterEachAttemptAndStopAtTheLimit(): void
    {
        $secondAttemptDue = $this->video(ProcessingStatusEnum::Failed, attempts: 2, minutesAgo: 120);
        $secondAttemptWaiting = $this->video(ProcessingStatusEnum::Failed, attempts: 2, minutesAgo: 90);
        $exhausted = $this->video(ProcessingStatusEnum::Failed, IngestRetryPolicy::MAX_ATTEMPTS, minutesAgo: 10000);

        $this->artisan('video-processing:requeue-failed')->assertExitCode(0);
        $this->artisan('video-processing:requeue-failed')->assertExitCode(0);

        Event::assertDispatchedTimes(VideoQueuedForIngest::class, 2);
        Event::assertDispatched(VideoQueuedForIngest::class, fn (VideoQueuedForIngest $e): bool => $e->video->is($secondAttemptDue));
        Event::assertNotDispatched(
            VideoQueuedForIngest::class,
            fn (VideoQueuedForIngest $e): bool => $e->video->is($secondAttemptWaiting) || $e->video->is($exhausted)
        );
    }

    public function testTheStuckRunRepairDoesNotBypassTheLimit(): void
    {
        $this->video(ProcessingStatusEnum::Running, IngestRetryPolicy::MAX_ATTEMPTS, minutesAgo: 10000);

        $this->artisan('video-processing:requeue-stale-running')->assertExitCode(0);

        Event::assertNotDispatched(VideoQueuedForIngest::class);
    }

    private function video(ProcessingStatusEnum $status, int $attempts, int $minutesAgo): Video
    {
        $video = Video::factory()->create([
            'disk' => 'local',
            'path' => 'videos/'.fake()->uuid().'.mp4',
            'processing_status' => $status,
            'meta' => ['ingest' => [
                'current_step' => 'upload_video_to_dropbox',
                'steps' => ['upload_video_to_dropbox' => ['status' => $status->value, 'attempts' => $attempts]],
            ]],
        ]);
        Storage::disk('local')->put($video->getAttribute('path'), 'content');
        $video->forceFill(['updated_at' => now()->subMinutes($minutesAgo)])->saveQuietly();

        return $video;
    }
}
