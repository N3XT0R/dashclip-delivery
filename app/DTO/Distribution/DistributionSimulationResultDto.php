<?php

declare(strict_types=1);

namespace App\DTO\Distribution;

/**
 * Outcome of one simulated distribution run.
 */
final readonly class DistributionSimulationResultDto
{
    /**
     * @param array{assigned:int, skipped:int, deferred:int, waiting:int, failed:int} $totals videos per outcome
     * @param array<int, int> $offersByChannel offers made, by channel id
     */
    public function __construct(
        public array $totals,
        public array $offersByChannel,
    ) {
    }

    public function offersOf(int $channelId): int
    {
        return $this->offersByChannel[$channelId] ?? 0;
    }
}
