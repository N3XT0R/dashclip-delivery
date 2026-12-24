<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\User;
use App\Models\Video;
use App\Models\VideoResubmission;
use Illuminate\Support\Collection;

class VideoResubmissionRepository
{
    public function exists(Video $video): bool
    {
        return VideoResubmission::query()->where('video_id', $video->getKey())->exists();
    }

    public function create(Video $video, User $user): VideoResubmission
    {
        return VideoResubmission::query()->create([
            'video_id' => $video->getKey(),
            'user_id' => $user->getKey(),
            'finished_at' => $video->deleted_at,
        ]);
    }

    /**
     * @return Collection<int, Video> resubmitted videos still waiting for their new offer, oldest first
     */
    public function pendingVideos(): Collection
    {
        return Video::query()
            ->whereHas('resubmission', static fn ($query) => $query->whereNull('offered_at'))
            ->orderBy('id')
            ->get();
    }

    /**
     * @param iterable<int, int> $videoIds videos that received a new offer
     */
    public function markOffered(iterable $videoIds): void
    {
        VideoResubmission::query()
            ->whereIn('video_id', collect($videoIds)->all())
            ->whereNull('offered_at')
            ->update(['offered_at' => now()]);
    }
}
