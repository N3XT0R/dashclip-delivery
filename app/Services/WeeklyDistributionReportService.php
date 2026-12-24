<?php

declare(strict_types=1);

namespace App\Services;

use App\Console\Commands\AssignDistribute;
use App\DTO\Distribution\WeeklyDistributionReportDto;
use App\Enum\Distribution\WeeklyRunStatusEnum;
use App\Mail\WeeklyDistributionReportMail;
use App\Repository\DistributionReportRepository;
use App\Repository\WeeklyReportRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Builds the report of a weekly distribution run and sends it once per calendar week to the
 * administrators.
 */
class WeeklyDistributionReportService
{
    private const int PERIOD_DAYS = 7;

    public function __construct(
        private readonly WeeklyReportRepository $reports,
        private readonly DistributionReportRepository $distribution,
    ) {
    }

    /**
     * @param CarbonInterface $startedAt start of the weekly run
     * @param int $exitCode exit code of the weekly run
     * @param string|null $failedStep step the run stopped at
     * @return WeeklyDistributionReportDto
     */
    public function build(CarbonInterface $startedAt, int $exitCode, ?string $failedStep): WeeklyDistributionReportDto
    {
        $until = CarbonImmutable::now();
        $from = $until->subDays(self::PERIOD_DAYS);
        $offers = $this->reports->offersOfDistributionSince($startedAt);

        return new WeeklyDistributionReportDto(
            from: $from,
            until: $until,
            status: $this->statusOf($exitCode, $offers),
            failedStep: $failedStep,
            offers: $offers,
            backlog: $this->distribution->backlog(Carbon::instance($until))['waiting'],
            downloads: $this->reports->downloadedOffers($from, $until),
            returns: $this->reports->returnedOffers($from, $until),
            failedVideos: $this->reports->failedVideos($from, $until),
        );
    }

    /**
     * Send the report unless its week was reported already.
     *
     * @param WeeklyDistributionReportDto $report
     * @return bool true when the report was sent with this call
     */
    public function sendOnce(WeeklyDistributionReportDto $report): bool
    {
        if (!$this->reports->claimWeek($report->week(), $report->status->value, $report->toArray())) {
            return false;
        }

        foreach ($this->reports->recipients() as $recipient) {
            Mail::to($recipient)->send(new WeeklyDistributionReportMail($recipient, $report));
        }

        return true;
    }

    private function statusOf(int $exitCode, ?int $offers): WeeklyRunStatusEnum
    {
        return match (true) {
            $exitCode === AssignDistribute::PARTIAL_FAILURE => WeeklyRunStatusEnum::PARTIAL,
            $exitCode !== Command::SUCCESS => WeeklyRunStatusEnum::FAILED,
            ($offers ?? 0) === 0 => WeeklyRunStatusEnum::EMPTY,
            default => WeeklyRunStatusEnum::SUCCESS,
        };
    }
}
