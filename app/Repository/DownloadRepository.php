<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\StatusEnum;
use App\Models\Download;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DownloadRepository
{
    /**
     * Downloads of videos that contain at least one clip created by the given user, including
     * downloads of deleted videos, with the owning assignment's video and channel eager-loaded.
     */
    public function forUser(User $user): Builder
    {
        return Download::query()
            ->whereHas('assignment', fn (Builder $query) => $query->whereHas(
                'videoWithTrashed',
                fn (Builder $video) => $video->whereHas(
                    'clipsWithTrashed',
                    fn (Builder $clip) => $clip->where('user_id', $user->getKey())
                )
            ))
            ->with(['assignment.videoWithTrashed', 'assignment.channel']);
    }

    /**
     * Downloads whose submitters were not told yet, with everything needed to describe them.
     *
     * @return EloquentCollection<int, Download>
     */
    public function pendingSubmitterNotification(): EloquentCollection
    {
        return Download::query()
            ->whereNull('submitter_notified_at')
            ->whereHas('assignment.videoWithTrashed')
            ->with([
                'assignment.channel',
                'assignment.videoWithTrashed.team',
                'assignment.videoWithTrashed.clipsWithTrashed.user',
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * The first download of each of the given assignments.
     *
     * @param list<int> $assignmentIds
     * @return Collection<int, int> download ids
     */
    public function firstDownloadIds(array $assignmentIds): Collection
    {
        return Download::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->selectRaw('MIN(id) AS first_id')
            ->groupBy('assignment_id')
            ->pluck('first_id')
            ->map(intval(...));
    }

    /**
     * @param list<int> $ids
     */
    public function markSubmitterNotified(array $ids): void
    {
        Download::query()->whereIn('id', $ids)->update(['submitter_notified_at' => now()]);
    }

    public function latestPerVideo(): Builder
    {
        return Download::query()
            ->selectRaw('MAX(downloads.id) AS id')
            ->join('assignments', 'downloads.assignment_id', '=', 'assignments.id')
            ->groupBy('assignments.video_id');
    }

    public function fetchDownloadedVideoIds(Carbon $threshold): Collection
    {
        return Download::query()
            ->join('assignments', 'downloads.assignment_id', '=', 'assignments.id')
            ->joinSub($this->latestPerVideo(), 'latest', function ($join) {
                $join->on('downloads.id', '=', 'latest.id');
            })
            ->where('assignments.status', StatusEnum::PICKEDUP->value)
            ->where('assignments.expires_at', '<', $threshold)
            ->pluck('assignments.video_id');
    }
}
