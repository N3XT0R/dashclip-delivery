<?php

declare(strict_types=1);

namespace App\Services;

use App\Console\Commands\AssignDistribute;
use App\DTO\Channel\ChannelInterestDto;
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
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Runs the regular distribution twice on the same data, once with the current weekly quotas and
 * once with changed ones or changed interest profiles, and rolls everything back. Bundles, blocks, preferred channels and
 * weights therefore follow exactly the rules of a real run, while offers, quotas, wait reasons
 * and runs stay untouched. The distribution itself sends no messages.
 *
 * Channels are drawn at random. Both runs start from the same seed, so a difference between them
 * comes from the quotas and not from the draw; the next real run draws anew.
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
     * @param array<int, ChannelInterestDto> $scenarioInterests interest profile by channel id, likewise
     * @throws DistributionAlreadyRunningException while a real distribution runs
     */
    public function compare(array $scenarioQuotas, array $scenarioInterests = []): DistributionComparisonDto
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

            $seed = random_int(0, PHP_INT_MAX);
            $current = $this->simulateRun($seed, static fn (): null => null);
            $scenario = $this->simulateRun($seed, function () use ($channels, $scenarioInterests): void {
                $this->simulation->applyWeeklyQuotas(
                    array_map(static fn (array $channel): int => $channel['scenario_quota'], $channels)
                );
                foreach ($scenarioInterests as $channelId => $interest) {
                    $this->simulation->applyInterest($channelId, $interest);
                }
            });
        } finally {
            while (DB::transactionLevel() > $level) {
                DB::rollBack();
            }
        }

        return new DistributionComparisonDto($dataAt, $current, $scenario, $channels);
    }

    /**
     * @param int $seed start of the channel draws
     * @param callable(): mixed $prepare changes made before the run, undone with it
     */
    private function simulateRun(int $seed, callable $prepare): DistributionSimulationResultDto
    {
        DB::beginTransaction();

        try {
            $prepare();
            $totals = $this->distributor->distribute(randomizer: new Randomizer(new Xoshiro256StarStar($seed)));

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
