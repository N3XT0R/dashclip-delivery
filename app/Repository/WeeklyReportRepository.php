<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\BatchTypeEnum;
use App\Enum\Guard\GuardEnum;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Models\WeeklyReport;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Reads the figures of the weekly distribution report and records which weeks were reported.
 */
class WeeklyReportRepository
{
    /** Offers of the distribution started at or after the given time, null when it did not start. */
    public function offersOfDistributionSince(CarbonInterface $startedAt): ?int
    {
        $batch = Batch::query()
            ->where('type', BatchTypeEnum::ASSIGN->value)
            ->where('started_at', '>=', $startedAt)
            ->latest('started_at')
            ->first();

        return $batch?->assignments()->count();
    }

    /** Offers downloaded at least once in the period; repeated downloads of an offer count once. */
    public function downloadedOffers(CarbonInterface $from, CarbonInterface $until): int
    {
        return Download::query()
            ->whereBetween('downloaded_at', [$from, $until])
            ->distinct()
            ->count('assignment_id');
    }

    /** Offers a channel returned in the period. */
    public function returnedOffers(CarbonInterface $from, CarbonInterface $until): int
    {
        return Assignment::query()
            ->where('status', StatusEnum::REJECTED->value)
            ->whereBetween('updated_at', [$from, $until])
            ->count();
    }

    /** Videos whose processing failed in the period and is still failed. */
    public function failedVideos(CarbonInterface $from, CarbonInterface $until): int
    {
        return Video::query()
            ->where('processing_status', ProcessingStatusEnum::Failed)
            ->whereBetween('updated_at', [$from, $until])
            ->count();
    }

    /**
     * @return Collection<int, User> administrators who receive the report
     */
    public function recipients(): Collection
    {
        return User::role(RoleEnum::SUPER_ADMIN->value, GuardEnum::DEFAULT->value)->get();
    }

    /**
     * Claim the week for a report. Only the first claim of a week succeeds, also when two runs race.
     *
     * @param string $week calendar week, e.g. 2026-W51
     * @param string $status run status of the report
     * @param array<string, mixed> $report the reported figures
     * @return bool true when this call claimed the week
     */
    public function claimWeek(string $week, string $status, array $report): bool
    {
        return WeeklyReport::query()->insertOrIgnore([
            'week' => $week,
            'status' => $status,
            'report' => json_encode($report, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]) === 1;
    }
}
