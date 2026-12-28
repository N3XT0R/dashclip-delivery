<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\Statistics\YearReviewDto;
use App\Models\Team;
use App\Models\User;
use App\Repository\SubmissionStatisticsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Puts together a submitter's year. The totals and channels are those of the statistics page for
 * the calendar year, so both always agree; months count distinct videos like the weeks there.
 */
class SubmissionYearReviewService
{
    public function __construct(
        private readonly SubmissionStatisticsService $statistics,
        private readonly SubmissionStatisticsRepository $repository,
    ) {
    }

    public function review(User $user, Team $team, int $year): YearReviewDto
    {
        $from = CarbonImmutable::create($year)->startOfYear();
        $until = $from->endOfYear();

        $submitted = $this->repository->submissionTimes($user, $team, $from, $until)
            ->map(static fn (mixed $time): int => CarbonImmutable::parse($time)->month)
            ->countBy();
        $offered = $this->videosPerMonth($this->repository->offers($user, $team, $from, $until));
        $downloaded = $this->videosPerMonth($this->repository->downloads($user, $team, $from, $until));

        $months = [];
        foreach (range(1, 12) as $month) {
            $months[] = [
                'month' => $month,
                'submitted' => (int) $submitted->get($month, 0),
                'offered' => (int) $offered->get($month, 0),
                'downloaded' => (int) $downloaded->get($month, 0),
            ];
        }

        return new YearReviewDto(
            $year,
            $this->statistics->summarize($user, $team, $from, $until),
            $months,
            $this->repository->sharedUsageCount($user, $team, $from, $until),
        );
    }

    /**
     * Years the user can choose: from the first video in the team up to now, newest first.
     *
     * @return list<int>
     */
    public function selectableYears(User $user, Team $team): array
    {
        $current = CarbonImmutable::now()->year;
        $first = min($current, $this->repository->firstSubmissionYear($user, $team) ?? $current);

        return range($current, $first);
    }

    /**
     * @param Collection<int, object{video_id: int, happened_at: string}> $events
     * @return Collection<int, int> distinct videos per month
     */
    private function videosPerMonth(Collection $events): Collection
    {
        return $events
            ->groupBy(static fn (object $event): int => CarbonImmutable::parse($event->happened_at)->month)
            ->map(static fn (Collection $group): int => $group->unique('video_id')->count());
    }
}
