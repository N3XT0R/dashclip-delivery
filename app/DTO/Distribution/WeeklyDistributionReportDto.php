<?php

declare(strict_types=1);

namespace App\DTO\Distribution;

use App\Enum\Distribution\WeeklyRunStatusEnum;
use Carbon\CarbonInterface;

/**
 * Figures of one weekly distribution run and the week before it. A null figure has no data behind
 * it, for example offers when the distribution did not run, and is reported as such, never as zero.
 */
final readonly class WeeklyDistributionReportDto
{
    /**
     * @param CarbonInterface $from start of the reported week
     * @param CarbonInterface $until end of the reported week, the end of the run
     * @param WeeklyRunStatusEnum $status
     * @param string|null $failedStep step the run stopped at
     * @param int|null $offers offers made by this run's distribution
     * @param int $backlog completed videos still waiting for a first offer
     * @param int $downloads offers downloaded at least once during the week
     * @param int $returns offers returned during the week
     * @param int $failedVideos videos whose processing failed during the week
     */
    public function __construct(
        public CarbonInterface $from,
        public CarbonInterface $until,
        public WeeklyRunStatusEnum $status,
        public ?string $failedStep,
        public ?int $offers,
        public int $backlog,
        public int $downloads,
        public int $returns,
        public int $failedVideos,
    ) {
    }

    /** Calendar week of the report, e.g. 2026-W51. */
    public function week(): string
    {
        return $this->until->format('o-\WW');
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toDateTimeString(),
            'until' => $this->until->toDateTimeString(),
            'status' => $this->status->value,
            'failed_step' => $this->failedStep,
            'offers' => $this->offers,
            'backlog' => $this->backlog,
            'downloads' => $this->downloads,
            'returns' => $this->returns,
            'failed_videos' => $this->failedVideos,
        ];
    }
}
