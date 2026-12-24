<?php

declare(strict_types=1);

namespace App\Mail;

use App\DTO\Distribution\WeeklyDistributionReportDto;
use App\Models\User;

/**
 * Weekly distribution report for an administrator.
 */
final class WeeklyDistributionReportMail extends AbstractLoggedMail
{
    public function __construct(
        public User $user,
        public WeeklyDistributionReportDto $report,
    ) {
        $this->subjectLine = __('mails.weekly_distribution_report.subject', [
            'week' => $report->week(),
            'status' => __('mails.weekly_distribution_report.status.'.$report->status->value),
        ]);
    }

    protected function viewName(): string
    {
        return 'emails.weekly-distribution-report';
    }

    /**
     * @return array{user: User, report: WeeklyDistributionReportDto, figures: array<string, string>}
     */
    protected function viewData(): array
    {
        $noData = __('mails.weekly_distribution_report.no_data');

        return [
            'user' => $this->user,
            'report' => $this->report,
            'figures' => [
                'offers' => $this->report->offers === null ? $noData : (string) $this->report->offers,
                'backlog' => (string) $this->report->backlog,
                'downloads' => (string) $this->report->downloads,
                'returns' => (string) $this->report->returns,
                'failed_videos' => (string) $this->report->failedVideos,
            ],
        ];
    }
}
