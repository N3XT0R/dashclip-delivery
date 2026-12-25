<?php

declare(strict_types=1);

namespace App\DTO\Health;

/**
 * Expected development of one storage target. Growth is estimated from the recent intake;
 * releases are files of deleted videos whose retention ends within the horizon and only become
 * free space once they are removed. A null value is not known.
 */
final readonly class StorageForecastDto
{
    /**
     * @param string $disk storage target
     * @param int $storedBytes bytes of video files stored now
     * @param int|null $freeBytes free space now, null without a capacity
     * @param int|null $totalBytes capacity, null when the target does not report one
     * @param int $growthBytes expected intake within the horizon
     * @param int $releaseBytes files due for removal within the horizon
     * @param int|null $projectedFreeBytes free space at the end of the horizon without the releases
     * @param int $historyDays days of intake the estimate is based on
     * @param bool $isShortHistory whether fewer days than the estimate window are known
     * @param list<array{week: string, added: int, released: int}> $weeks recent intake and removals
     */
    public function __construct(
        public string $disk,
        public int $storedBytes,
        public ?int $freeBytes,
        public ?int $totalBytes,
        public int $growthBytes,
        public int $releaseBytes,
        public ?int $projectedFreeBytes,
        public int $historyDays,
        public bool $isShortHistory,
        public array $weeks,
    ) {
    }
}
