<?php

declare(strict_types=1);

namespace App\DTO\Statistics;

/**
 * Submitted, offered and downloaded videos of one submitter in one team and period. Every number
 * counts distinct videos, so a video offered to several channels or downloaded twice counts once.
 */
final readonly class SubmissionStatisticsDto
{
    /**
     * @param array{submitted: int, offered: int, downloaded: int} $totals distinct videos in the period
     * @param list<array{week: string, label: string, submitted: int, offered: int, downloaded: int}> $weeks
     *     per calendar week, keyed (Y-m-d) and labelled (d.m.Y) by its Monday, oldest first
     * @param list<array{channel: string, offered: int, downloaded: int}> $channels per channel, most
     *     offered first
     */
    public function __construct(
        public array $totals,
        public array $weeks,
        public array $channels,
    ) {
    }

    /** Whether nothing at all happened in the period. */
    public function isEmpty(): bool
    {
        return array_sum($this->totals) === 0;
    }
}
