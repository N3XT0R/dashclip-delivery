<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Video;

use App\Application\Video\RetryVideoProcessingUseCase;
use App\Enum\ProcessingStatusEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Models\Video;
use Illuminate\Support\Facades\Event;
use Tests\DatabaseTestCase;

final class RetryVideoProcessingUseCaseTest extends DatabaseTestCase
{
    public function testGivesTheFailedStepItsAttemptsBackAndKeepsCompletedSteps(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $video = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Failed,
            'meta' => ['ingest' => [
                'current_step' => 'upload_video_to_dropbox',
                'steps' => [
                    'validate_input_file' => ['status' => 'completed', 'attempts' => 1],
                    'upload_video_to_dropbox' => ['status' => 'failed', 'attempts' => 5],
                ],
            ]],
        ]);

        $this->app->make(RetryVideoProcessingUseCase::class)->handle($video);

        $steps = $video->fresh()->meta['ingest']['steps'];
        self::assertSame(0, $steps['upload_video_to_dropbox']['attempts']);
        self::assertSame(['status' => 'completed', 'attempts' => 1], $steps['validate_input_file']);
        Event::assertDispatched(VideoQueuedForIngest::class, fn (VideoQueuedForIngest $event): bool => $event->video->is($video));
    }

    public function testAVideoWithoutRecordedStepIsQueuedUnchanged(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $video = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Failed, 'meta' => null]);

        $this->app->make(RetryVideoProcessingUseCase::class)->handle($video);

        self::assertNull($video->fresh()->meta);
        Event::assertDispatchedTimes(VideoQueuedForIngest::class, 1);
    }
}
