<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Assignment;
use App\Models\Download;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reads the raw events behind a submitter's statistics. Videos whose distribution is finished are
 * deleted, so they are read with their deleted rows to keep the history complete.
 */
class SubmissionStatisticsRepository
{
    /**
     * @return Collection<int, CarbonInterface> creation time of every video submitted in the period
     */
    public function submissionTimes(User $user, Team $team, CarbonInterface $from, CarbonInterface $until): Collection
    {
        return $this->videoScope($user, $team)
            ->whereBetween('created_at', [$from, $until])
            ->pluck('created_at');
    }

    /**
     * @return Collection<int, object{video_id: int, channel: string, happened_at: string}> offers made in
     *     the period
     */
    public function offers(User $user, Team $team, CarbonInterface $from, CarbonInterface $until): Collection
    {
        return Assignment::query()
            ->join('channels', 'channels.id', '=', 'assignments.channel_id')
            ->whereIn('assignments.video_id', $this->videoScope($user, $team)->select('videos.id'))
            ->whereBetween('assignments.created_at', [$from, $until])
            ->toBase()
            ->get(['assignments.video_id', 'channels.name as channel', 'assignments.created_at as happened_at']);
    }

    /**
     * @return Collection<int, object{video_id: int, channel: string, happened_at: string}> downloads made
     *     in the period
     */
    public function downloads(User $user, Team $team, CarbonInterface $from, CarbonInterface $until): Collection
    {
        return Download::query()
            ->join('assignments', 'assignments.id', '=', 'downloads.assignment_id')
            ->join('channels', 'channels.id', '=', 'assignments.channel_id')
            ->whereIn('assignments.video_id', $this->videoScope($user, $team)->select('videos.id'))
            ->whereBetween('downloads.downloaded_at', [$from, $until])
            ->toBase()
            ->get(['assignments.video_id', 'channels.name as channel', 'downloads.downloaded_at as happened_at']);
    }

    /**
     * @return int usages of the user's videos that channels shared with the submitter in the period
     */
    public function sharedUsageCount(User $user, Team $team, CarbonInterface $from, CarbonInterface $until): int
    {
        return Assignment::query()
            ->whereIn('video_id', $this->videoScope($user, $team)->select('videos.id'))
            ->whereBetween('usage_shared_at', [$from, $until])
            ->count();
    }

    /**
     * @return int|null calendar year of the user's first video in the team, null without any
     */
    public function firstSubmissionYear(User $user, Team $team): ?int
    {
        $first = $this->videoScope($user, $team)->min('created_at');

        return $first === null ? null : Carbon::parse($first)->year;
    }

    /**
     * @return Builder<Video> the user's videos in the team, deleted ones included
     */
    private function videoScope(User $user, Team $team): Builder
    {
        return Video::withTrashed()
            ->where('videos.team_id', $team->getKey())
            ->whereHas('clipsWithTrashed', fn (Builder $clips): Builder => $clips->where('user_id', $user->getKey()));
    }
}
