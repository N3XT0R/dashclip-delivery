<?php

declare(strict_types=1);

namespace App\Application\Video;

use App\Exceptions\Video\VideoNotResubmittableException;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoResubmission;
use App\Repository\VideoRepository;
use App\Repository\VideoResubmissionRepository;
use App\Services\Video\VideoResubmissionService;
use Illuminate\Support\Facades\DB;

/**
 * Offers a finished video again: it and its clips are restored and stay in the distribution pool
 * until the next run makes one new offer. Offers, downloads and the history stay as they are.
 */
readonly class ResubmitVideoUseCase
{
    public function __construct(
        private VideoResubmissionService $rules,
        private VideoResubmissionRepository $resubmissions,
        private VideoRepository $videos,
    ) {
    }

    /**
     * @throws VideoNotResubmittableException when a rule prevents it, checked again under a lock
     */
    public function handle(Video $video, User $user): VideoResubmission
    {
        return DB::transaction(function () use ($video, $user): VideoResubmission {
            $locked = Video::withTrashed()->whereKey($video->getKey())->lockForUpdate()->firstOrFail();
            $check = $this->rules->check($locked, $user);
            if (!$check->state->isAllowed()) {
                throw new VideoNotResubmittableException($check);
            }

            $resubmission = $this->resubmissions->create($locked, $user);
            $this->videos->restoreWithClips($locked);

            return $resubmission;
        });
    }
}
