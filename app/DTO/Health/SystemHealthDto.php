<?php

declare(strict_types=1);

namespace App\DTO\Health;

use App\Enum\Health\ProcessHealthStatusEnum;
use Carbon\CarbonInterface;

/**
 * One measurement of the system health. A null value means the measurement is not available.
 */
final readonly class SystemHealthDto
{
    /**
     * @param CarbonInterface $measuredAt when the values were read
     * @param list<array{task: string, status: ProcessHealthStatusEnum, due_at: CarbonInterface,
     *     succeeded_at: CarbonInterface|null, failed_at: CarbonInterface|null}> $processes scheduled
     *     processes, those needing attention first
     * @param array{pending: int|null, failed: int|null} $queue jobs waiting and failed jobs kept
     * @param list<array{disk: string, free: int|null, total: int|null, used_percent: float|null,
     *     warning: bool}> $disks local storage targets
     */
    public function __construct(
        public CarbonInterface $measuredAt,
        public array $processes,
        public array $queue,
        public array $disks,
    ) {
    }

    /** Whether any storage target is nearly full. */
    public function hasDiskWarning(): bool
    {
        return in_array(true, array_column($this->disks, 'warning'), true);
    }
}
