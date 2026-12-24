<?php

declare(strict_types=1);

namespace App\DTO\Distribution;

use Carbon\CarbonImmutable;

/**
 * The current configuration and a quota scenario, both simulated on the same data.
 */
final readonly class DistributionComparisonDto
{
    /**
     * @param CarbonImmutable $dataAt time of the data both runs were simulated on
     * @param array<int, array{name: string, quota: int, scenario_quota: int}> $channels active channels by id
     */
    public function __construct(
        public CarbonImmutable $dataAt,
        public DistributionSimulationResultDto $current,
        public DistributionSimulationResultDto $scenario,
        public array $channels,
    ) {
    }
}
