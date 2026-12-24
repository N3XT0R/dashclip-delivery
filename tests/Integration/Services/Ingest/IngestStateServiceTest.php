<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Ingest;

use App\Enum\Ingest\IngestStepEnum;
use App\Enum\ProcessingStatusEnum;
use App\Events\Ingest\VideoFailed;
use App\Models\Video;
use App\Services\Ingest\IngestStateService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\DatabaseTestCase;

final class IngestStateServiceTest extends DatabaseTestCase
{
    public function testAFailedStepKeepsTimeAndErrorTypeForTheRetryPolicy(): void
    {
        Carbon::setTestNow('2026-12-16 12:00:00');
        Event::fake([VideoFailed::class]);
        $video = Video::factory()->create(['meta' => null]);
        $state = $this->app->make(IngestStateService::class);

        $state->markStepRunning($video, IngestStepEnum::UploadVideoToDropbox);
        $state->markStepFailed($video, IngestStepEnum::UploadVideoToDropbox, new RuntimeException('timeout'));
        $state->markProcessingStatus($video, ProcessingStatusEnum::Failed);

        $step = $video->fresh()->meta['ingest']['steps']['upload_video_to_dropbox'];
        self::assertSame('failed', $step['status']);
        self::assertSame(1, $step['attempts']);
        self::assertSame('2026-12-16 12:00:00', $step['finished_at']);
        self::assertSame(['message' => 'timeout', 'type' => RuntimeException::class], $step['error']);
        self::assertSame(ProcessingStatusEnum::Failed, $video->fresh()->processing_status);
        Event::assertDispatched(VideoFailed::class);
        Carbon::setTestNow();
    }

    public function testReportsProgressAndMissingSteps(): void
    {
        $state = $this->app->make(IngestStateService::class);
        $steps = [IngestStepEnum::ValidateInputFile, IngestStepEnum::LookupAndUpdateVideoHash];
        $video = Video::factory()->create(['meta' => ['ingest' => ['steps' => [
            'validate_input_file' => ['status' => 'completed'],
        ]]]]);

        self::assertSame(1, $state->countCompletedSteps($video, $steps));
        self::assertSame(50, $state->getProgressPercent($video, $steps));
        self::assertSame(0, $state->getProgressPercent($video, []));
        self::assertTrue($state->hasMissingSteps($video, $steps));
        self::assertFalse($state->hasMissingSteps($video, [IngestStepEnum::ValidateInputFile]));
        self::assertFalse($state->dependenciesAreCompleted($video, $steps));
        self::assertTrue($state->dependenciesAreCompleted($video, [IngestStepEnum::ValidateInputFile]));
    }
}
