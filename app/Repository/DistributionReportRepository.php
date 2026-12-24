<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\BatchTypeEnum;
use App\Enum\ProcessingStatusEnum;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Video;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class DistributionReportRepository
{
    /** @return Collection<int, Channel> Including paused channels that the distributor skips. */
    public function channels(): Collection
    {
        return Channel::query()->with('assignedTeams:id,name')->orderBy('name')
            ->get(['id', 'name', 'is_video_reception_paused', 'reception_pause_starts_at', 'reception_pause_ends_at']);
    }

    /**
     * Count persisted offers, including repeat rounds, independently of later status changes.
     *
     * @return array<int, array<int, array{rotation: int, preferred: int}>> Pool and channel IDs, zero for non-team uploads.
     */
    public function offers(Batch $batch): array
    {
        $totals = [];
        $offers = $batch->assignments()->with('videoWithTrashed:id,team_id')
            ->get(['channel_id', 'video_id', 'via_preferred_channel']);

        foreach ($offers as $offer) {
            $pool = $offer->videoWithTrashed->team_id ?? 0;
            $totals[$pool][$offer->channel_id] ??= ['rotation' => 0, 'preferred' => 0];
            $totals[$pool][$offer->channel_id][$offer->via_preferred_channel ? 'preferred' : 'rotation']++;
        }

        return $totals;
    }

    /** @return array{waiting: int, week: int, hours: ?int} Completed videos still awaiting a first offer. */
    public function backlog(Carbon $end): array
    {
        $summary = Video::query()->where('processing_status', ProcessingStatusEnum::Completed)
            ->whereDoesntHave('assignments')
            ->selectRaw('COUNT(*) AS waiting, MIN(created_at) AS oldest')
            ->selectRaw('COUNT(CASE WHEN created_at <= ? THEN 1 END) AS week', [$end->copy()->subHours(168)])
            ->firstOrFail();

        return [
            'waiting' => (int) $summary->waiting,
            'week' => (int) $summary->week,
            'hours' => $summary->oldest === null ? null : (int) Carbon::parse($summary->oldest)->diffInHours($end),
        ];
    }

    /** @param array<string, mixed> $report Immutable capacity, offer and backlog values for this run. */
    public function store(Batch $batch, array $report): void
    {
        $batch->mergeCasts(['distribution_report' => 'array'])->forceFill(['distribution_report' => $report])->save();
    }

    /** @return Collection<int, Batch> Completed runs including older batches without capacity data. */
    public function recent(int $weeks): Collection
    {
        return Batch::query()->where('type', BatchTypeEnum::ASSIGN)
            ->whereBetween('finished_at', [now()->subWeeks($weeks), now()])
            ->withCasts(['distribution_report' => 'array'])
            ->orderByDesc('finished_at')->orderByDesc('id')
            ->get(['id', 'finished_at', 'stats', 'distribution_report']);
    }
}
