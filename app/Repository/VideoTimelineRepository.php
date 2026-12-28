<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Assignment;
use App\Models\Video;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;

final class VideoTimelineRepository
{
    /**
     * Load the offer history for one video without fetching download credentials or client details.
     *
     * @return Collection<int, Assignment>
     */
    public function assignments(Video $video): Collection
    {
        return $video->assignments()
            ->with([
                'channel:id,name',
                'downloads:id,assignment_id,downloaded_at',
                'activities' => static fn (MorphMany $activities) => $activities
                    ->select(['id', 'subject_id', 'subject_type', 'properties', 'created_at'])
                    ->where('event', 'updated')
                    ->orderBy('id'),
            ])
            ->orderBy('id')
            ->get([
                'id',
                'channel_id',
                'created_at',
                'offer_round',
                'status',
                'expires_at',
                'usage_reference',
                'usage_video_url',
                'usage_shared_at',
            ]);
    }
}
