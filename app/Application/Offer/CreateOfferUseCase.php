<?php

declare(strict_types=1);

namespace App\Application\Offer;

use App\Enum\BatchTypeEnum;
use App\Exceptions\Video\VideoUnavailableForOfferException;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Video;
use App\Repository\AssignmentRepository;
use App\Services\BatchService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

readonly class CreateOfferUseCase
{
    public function __construct(
        private BatchService $batchService,
        private AssignmentRepository $assignmentRepository,
    ) {
    }

    /**
     * Create a manual API offer: wraps the assignment in a fresh batch of type
     * "api" and applies the default expiry TTL.
     *
     * Batch and assignment creation are wrapped in a single transaction so a
     * race that still hits the assignments video_id/channel_id unique index
     * cannot leave an orphaned batch behind. Such a race is translated into the
     * same 422 the StoreOfferRequest returns when the duplicate is caught up
     * front, instead of surfacing a database error.
     *
     * @throws ValidationException when reception is paused, the pair already exists or the video was deleted
     */
    public function handle(Video $video, Channel $channel): Assignment
    {
        if ($channel->isReceptionPaused()) {
            throw ValidationException::withMessages([
                'channel_id' => 'The selected channel has paused video reception.',
            ]);
        }

        try {
            return DB::transaction(function () use ($video, $channel): Assignment {
                $batch = $this->batchService->startBatch(BatchTypeEnum::API);

                $offer = $this->assignmentRepository->createAssignment($video, $channel, $batch);
                $offer->setExpiresAt();
                $offer->save();

                return $offer;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'video_id' => 'An offer for this video and channel already exists.',
            ]);
        } catch (VideoUnavailableForOfferException) {
            // deleted between the request validation and the locked insert; the batch is rolled back
            throw ValidationException::withMessages([
                'video_id' => 'The selected video is not accessible.',
            ]);
        }
    }
}
