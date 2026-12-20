<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\ProcessingStatusEnum;
use App\Models\Video;

final class VideoWaitRepository
{
    /**
     * Record the last decision in batches without resetting the video's processing age.
     * Only videos still waiting for their first offer need an explanation.
     *
     * @param array<string, list<int>> $idsByOutcome Video IDs grouped by distribution outcome.
     */
    public function record(array $idsByOutcome): void
    {
        $checkedAt = now();
        foreach ($idsByOutcome as $outcome => $ids) {
            foreach (array_chunk($ids, 500) as $chunk) {
                $videos = Video::query()->whereKey($chunk);
                if ($outcome === 'assigned') {
                    $videos->whereNotNull('distribution_checked_at');
                } else {
                    $videos->where('processing_status', ProcessingStatusEnum::Completed->value)
                        ->whereDoesntHave('assignments');
                }

                $videos->toBase()->update([
                    'distribution_wait_reason' => $outcome === 'assigned' ? null : $outcome,
                    'distribution_checked_at' => $outcome === 'assigned' ? null : $checkedAt,
                ]);
            }
        }
    }
}
