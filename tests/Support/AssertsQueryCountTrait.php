<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Detects views whose number of database queries grows with the number of listed rows (N+1).
 *
 * Query counts are deterministic, unlike run times, so the check is safe to run in every CI build.
 * Only reading queries count: writing one record per listed row, such as a download token per offer,
 * is intended work and not a missing eager load.
 */
trait AssertsQueryCountTrait
{
    /** Rows of the small data set. */
    private int $smallRowCount = 2;

    /** Rows of the larger data set, enough to make one extra query per row visible. */
    private int $largeRowCount = 8;

    /**
     * Render a view with a small and a larger data set and fail when the larger one needs more queries.
     *
     * @param string $view Name of the view in the failure message.
     * @param Closure(int): void $addRows Adds the given number of rows visible to the same user.
     * @param Closure(): void $render Requests the view once and asserts that it rendered.
     * @param int $allowedGrowth Justified constant extra queries of the larger data set.
     */
    protected function assertQueryCountDoesNotGrow(
        string $view,
        Closure $addRows,
        Closure $render,
        int $allowedGrowth = 0,
    ): void {
        $addRows($this->smallRowCount);
        $smallQueries = $this->countQueries($render);

        $addRows($this->largeRowCount - $this->smallRowCount);
        $largeQueries = $this->countQueries($render);

        self::assertLessThanOrEqual($smallQueries + $allowedGrowth, $largeQueries, sprintf(
            '%s: %d rows needed %d queries, %d rows needed %d (+%d, allowed +%d).',
            $view,
            $this->smallRowCount,
            $smallQueries,
            $this->largeRowCount,
            $largeQueries,
            $largeQueries - $smallQueries,
            $allowedGrowth,
        ));
    }

    /**
     * Count the reading queries of one request after a warm-up request, so caches filled once do not count.
     *
     * @param Closure(): void $render
     */
    private function countQueries(Closure $render): int
    {
        $render();
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $render();

            return count(array_filter(
                DB::getQueryLog(),
                static fn (array $entry): bool => str_starts_with(strtolower(ltrim($entry['query'])), 'select'),
            ));
        } finally {
            DB::disableQueryLog();
        }
    }
}
