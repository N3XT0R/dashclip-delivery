<?php

declare(strict_types=1);

namespace App\Application\Video;

use App\Events\Video\VideoQueuedForIngest;
use App\Models\Video;
use App\Services\Ingest\IngestStateService;
use Illuminate\Support\Facades\Log;

/**
 * Starts the processing of a video again on request, after the cause of its failure was fixed. The
 * current step gets its automatic attempts back; completed steps are not run again.
 */
readonly class RetryVideoProcessingUseCase
{
    public function __construct(private IngestStateService $ingestState)
    {
    }

    public function handle(Video $video): void
    {
        $this->ingestState->resetCurrentStepAttempts($video);
        VideoQueuedForIngest::dispatch($video);

        Log::info('Video processing restarted on request', [
            'video_id' => $video->getKey(),
            'step' => $this->ingestState->getCurrentStep($video),
        ]);
    }
}
