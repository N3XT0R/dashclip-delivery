<?php

declare(strict_types=1);

namespace App\DTO\Statistics;

/**
 * A submitter's calendar year: the year's statistics and how they developed month by month.
 */
final readonly class YearReviewDto
{
    /**
     * @param int $year calendar year
     * @param SubmissionStatisticsDto $statistics the year counted like the statistics page
     * @param list<array{month: int, submitted: int, offered: int, downloaded: int}> $months January first
     * @param int $publications usages the channels shared with the submitter during the year
     */
    public function __construct(
        public int $year,
        public SubmissionStatisticsDto $statistics,
        public array $months,
        public int $publications = 0,
    ) {
    }

    /** Channels that were offered at least one of the videos during the year. */
    public function channelsReached(): int
    {
        return count(array_filter(
            $this->statistics->channels,
            static fn (array $channel): bool => $channel['offered'] > 0,
        ));
    }

    public function isEmpty(): bool
    {
        return $this->statistics->isEmpty() && $this->publications === 0;
    }
}
