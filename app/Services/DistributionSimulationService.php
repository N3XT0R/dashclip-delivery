<?php

declare(strict_types=1);

namespace App\Services;

use App\Console\Commands\AssignDistribute;
use App\DTO\Distribution\DistributionComparisonDto;
use App\DTO\Distribution\DistributionSimulationResultDto;
use App\Exceptions\Distribution\DistributionAlreadyRunningException;
use App\Models\Channel;
use App\Repository\ChannelRepository;
use App\Repository\DistributionSimulationRepository;
use Carbon\CarbonImmutable;
use Illuminate\Console\CacheCommandMutex;
use Illuminate\Console\CommandMutex;
use Illuminate\Support\Facades\DB;

/**
 * Runs the regular distribution twice on the same data, once with the current weekly quotas and
 * once with changed ones, and rolls everything back. Bundles, blocks, preferred channels and
 * rotation therefore follow exactly the rules of a real run, while offers, quotas, wait reasons
 * and runs stay untouched. The distribution itself sends no messages.
 */
class DistributionSimulationService
{
    public function __construct(
        private readonly AssignmentDistributor $distributor,
        private readonly DistributionSimulationRepository $simulation,
        private readonly ChannelRepository $channels,
    ) {
    }

    /**
     * @param array<int, int> $scenarioQuotas weekly quota by channel id; channels left out keep theirs
     * @throws DistributionAlreadyRunningException while a real distribution runs
     */
    public function compare(array $scenarioQuotas): DistributionComparisonDto
    {
        if ($this->distributionMutex()->exists(app(AssignDistribute::class))) {
            throw new DistributionAlreadyRunningException('A distribution is running, try the simulation afterwards.');
        }

        $level = DB::transactionLevel();
        DB::beginTransaction();

        try {
            $dataAt = CarbonImmutable::now();
            $channels = $this->channels->getActiveChannels()
                ->mapWithKeys(static fn (Channel $channel): array => [$channel->getKey() => [
                    'name' => (string) $channel->name,
                    'quota' => (int) $channel->weekly_quota,
                    'scenario_quota' => max(0, (int) ($scenarioQuotas[$channel->getKey()] ?? $channel->weekly_quota)),
                ]])
                ->all();

            $current = $this->simulateRun(static fn (): null => null);
            $scenario = $this->simulateRun(fn () => $this->simulation->applyWeeklyQuotas(
                array_map(static fn (array $channel): int => $channel['scenario_quota'], $channels)
            ));
        } finally {
            while (DB::transactionLevel() > $level) {
                DB::rollBack();
            }
        }

        return new DistributionComparisonDto($dataAt, $current, $scenario, $channels);
    }

    /**
     * @param callable(): mixed $prepare changes made before the run, undone with it
     */
    private function simulateRun(callable $prepare): DistributionSimulationResultDto
    {
        DB::beginTransaction();

        try {
            $prepare();
            $totals = $this->distributor->distribute();

            return new DistributionSimulationResultDto($totals, $this->simulation->offersOfLatestRun());
        } finally {
            DB::rollBack();
        }
    }

    /**
     * The lock a real distribution holds while it runs, resolved the way the console does.
     */
    private function distributionMutex(): CommandMutex
    {
        return app()->bound(CommandMutex::class) ? app(CommandMutex::class) : app(CacheCommandMutex::class);
    }
}
