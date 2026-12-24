<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\BatchTypeEnum;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;

/**
 * Reads and temporarily changes what a simulated distribution needs. Changes are only made inside
 * the simulation's transaction, which is always rolled back.
 */
class DistributionSimulationRepository
{
    /**
     * @return array<int, int> offers of the newest distribution run, by channel id
     */
    public function offersOfLatestRun(): array
    {
        $batchId = Batch::query()->where('type', BatchTypeEnum::ASSIGN->value)->max('id');

        return Assignment::query()
            ->where('batch_id', $batchId)
            ->selectRaw('channel_id, COUNT(*) AS offers')
            ->groupBy('channel_id')
            ->pluck('offers', 'channel_id')
            ->map(static fn (mixed $offers): int => (int) $offers)
            ->all();
    }

    /**
     * Without model events, so no notice about a channel change goes out.
     *
     * @param array<int, int> $quotas weekly quota by channel id
     */
    public function applyWeeklyQuotas(array $quotas): void
    {
        foreach ($quotas as $channelId => $quota) {
            Channel::query()->whereKey($channelId)->toBase()->update(['weekly_quota' => max(0, $quota)]);
        }
    }
}
