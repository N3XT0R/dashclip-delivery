<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\Statistics\SubmissionStatisticsDto;
use App\Models\Team;
use App\Models\User;
use App\Repository\SubmissionStatisticsRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Summarizes a submitter's videos per period, calendar week and channel.
 */
class SubmissionStatisticsService
{
    public function __construct(private readonly SubmissionStatisticsRepository $repository)
    {
    }

    /**
     * @param User $user the submitter
     * @param Team $team the selected personal or team context
     * @param CarbonInterface $from first day of the period
     * @param CarbonInterface $until last day of the period, included
     * @return SubmissionStatisticsDto
     */
    public function summarize(User $user, Team $team, CarbonInterface $from, CarbonInterface $until): SubmissionStatisticsDto
    {
        $from = CarbonImmutable::instance($from)->startOfDay();
        $until = CarbonImmutable::instance($until)->endOfDay();

        $submitted = $this->repository->submissionTimes($user, $team, $from, $until)
            ->map(fn (mixed $time): string => $this->weekOf($time));
        $offers = $this->repository->offers($user, $team, $from, $until);
        $downloads = $this->repository->downloads($user, $team, $from, $until);

        return new SubmissionStatisticsDto(
            totals: [
                'submitted' => $submitted->count(),
                'offered' => $offers->unique('video_id')->count(),
                'downloaded' => $downloads->unique('video_id')->count(),
            ],
            weeks: $this->weeks($from, $until, $submitted, $offers, $downloads),
            channels: $this->channels($offers, $downloads),
        );
    }

    /**
     * @param Collection<int, string> $submitted week of each submission
     * @param Collection<int, object> $offers
     * @param Collection<int, object> $downloads
     * @return list<array{week: string, label: string, submitted: int, offered: int, downloaded: int}>
     */
    private function weeks(
        CarbonImmutable $from,
        CarbonImmutable $until,
        Collection $submitted,
        Collection $offers,
        Collection $downloads,
    ): array {
        $submittedPerWeek = $submitted->countBy();
        $offeredPerWeek = $this->distinctVideosPer($offers, fn (object $row): string => $this->weekOf($row->happened_at));
        $downloadedPerWeek = $this->distinctVideosPer(
            $downloads,
            fn (object $row): string => $this->weekOf($row->happened_at)
        );

        $weeks = [];
        for ($week = $from->startOfWeek(); $week <= $until; $week = $week->addWeek()) {
            $key = $week->toDateString();
            $weeks[] = [
                'week' => $key,
                'label' => $week->format('d.m.Y'),
                'submitted' => $submittedPerWeek->get($key, 0),
                'offered' => $offeredPerWeek->get($key, 0),
                'downloaded' => $downloadedPerWeek->get($key, 0),
            ];
        }

        return $weeks;
    }

    /**
     * @param Collection<int, object> $offers
     * @param Collection<int, object> $downloads
     * @return list<array{channel: string, offered: int, downloaded: int}>
     */
    private function channels(Collection $offers, Collection $downloads): array
    {
        $offered = $this->distinctVideosPer($offers, static fn (object $row): string => $row->channel);
        $downloaded = $this->distinctVideosPer($downloads, static fn (object $row): string => $row->channel);

        return $offered->keys()->merge($downloaded->keys())->unique()
            ->map(static fn (string $channel): array => [
                'channel' => $channel,
                'offered' => $offered->get($channel, 0),
                'downloaded' => $downloaded->get($channel, 0),
            ])
            ->sortBy([['offered', 'desc'], ['channel', 'asc']])
            ->values()
            ->all();
    }

    /**
     * @param Collection<int, object> $rows events with a video_id
     * @param callable(object): string $groupOf the group of one event
     * @return Collection<string, int> distinct videos per group
     */
    private function distinctVideosPer(Collection $rows, callable $groupOf): Collection
    {
        return $rows->groupBy($groupOf)
            ->map(static fn (Collection $group): int => $group->unique('video_id')->count());
    }

    /** Monday of the calendar week of the given time, as Y-m-d. */
    private function weekOf(mixed $time): string
    {
        return CarbonImmutable::parse($time)->startOfWeek()->toDateString();
    }
}
