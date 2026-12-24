<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Batch;
use App\Models\Channel;
use App\Repository\DistributionReportRepository;

final readonly class DistributionReportService
{
    public function __construct(private DistributionReportRepository $reports)
    {
    }

    /**
     * Regular uploader pools share their initial weekly allowance. An explicit override
     * resets the available places for each uploader, so those allowances add up.
     *
     * @param array<int, int> $initial Places at first use by channel ID.
     * @param array<int, int> $current Remaining places before this uploader's assignments.
     * @return array<int, int>
     */
    public static function availablePlaces(array $initial, array $current, bool $override): array
    {
        if (!$override) {
            return $initial + $current;
        }

        foreach ($current as $id => $count) {
            $initial[$id] = min(PHP_INT_MAX, ($initial[$id] ?? 0) + $count);
        }

        return $initial;
    }

    /**
     * Snapshot only pools considered by the run, including their paused channels.
     *
     * @param array<int, array<int, int>> $places Per-channel capacities keyed by team ID, zero for regular uploads.
     */
    public function record(Batch $batch, array $places): void
    {
        $rows = [];
        $offers = $this->reports->offers($batch);
        foreach ($this->reports->channels() as $channel) {
            foreach ($this->pools($channel, $places) as $id => $name) {
                $rows[] = $this->row($channel, $name, $places[$id][$channel->id] ?? 0, $offers[$id][$channel->id] ?? []);
            }
        }

        $this->reports->store($batch, $this->reports->backlog($batch->finished_at) + ['rows' => $rows]);
    }

    /**
     * @param array<int, array<int, int>> $places Pools involved in this run.
     * @return array<int, string|null> Pool names indexed by team ID.
     */
    private function pools(Channel $channel, array $places): array
    {
        $teams = $channel->assignedTeams->pluck('name', 'id')->all();

        return array_intersect_key([0 => null] + $teams, $places);
    }

    /**
     * @param array{rotation?:int, preferred?:int} $offers Counts for a single pool and channel.
     * @return array{channel:string, id:int, team:?string, paused:bool, places:?int, assigned:int, rotation:int, preferred:int, usage:?float}
     */
    private function row(Channel $channel, ?string $team, int $places, array $offers): array
    {
        $assigned = array_sum($offers);
        $capacity = $places === PHP_INT_MAX ? null : $places;

        return [
            'id' => $channel->getKey(),
            'channel' => $channel->name,
            'team' => $team,
            'paused' => $channel->isReceptionPaused(),
            'places' => $capacity,
            'assigned' => $assigned,
            'rotation' => $offers['rotation'] ?? 0,
            'preferred' => $offers['preferred'] ?? 0,
            'usage' => $capacity ? round(100 * $assigned / $capacity, 1) : null,
        ];
    }
}
