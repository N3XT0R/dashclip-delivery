<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Enum\Offer\OfferReturnReasonEnum;
use App\Filament\Admin\Resources\Batches\BatchResource;
use App\Repository\DistributionReportRepository;
use App\Repository\OfferReturnRepository;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

final class DistributionAnalytics extends Page
{
    private const array PERIODS = [4, 8, 12];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected string $view = 'filament.admin.pages.distribution-analytics';

    public int $weeks = 4;
    public int $channel = 0;

    /** A channel from an older period might not appear in the new selection. */
    public function updatedWeeks(): void
    {
        $this->channel = 0;
    }

    public static function canAccess(): bool
    {
        return BatchResource::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('distribution.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('filament.admin.navigation.system');
    }

    public function getTitle(): string
    {
        return self::getNavigationLabel();
    }

    /**
     * Use the newest recorded channel name in the filter, keeping each run's original labels.
     *
     * @return array{periods:list<int>, channels:array<int, string>, runs:list<array<string, mixed>>,
     *     returnReasons:list<array{channel: string, reason: string, returns: int}>}
     */
    protected function getViewData(): array
    {
        $weeks = in_array($this->weeks, self::PERIODS, true) ? $this->weeks : 4;
        $channels = [];
        $runs = [];
        foreach (app(DistributionReportRepository::class)->recent($weeks) as $batch) {
            $report = $batch->distribution_report;
            $rows = [];
            foreach ($report['rows'] ?? [] as $row) {
                $channels[$row['id']] ??= $row['channel'];
                if (!$this->channel || $this->channel === $row['id']) {
                    $rows[] = $row;
                }
            }

            $runs[] = [
                'id' => $batch->getKey(),
                'end' => $batch->finished_at->format('d.m.Y H:i'),
                'assigned' => $batch->stats['assigned'] ?? '–',
                'summary' => $report,
                'rows' => $rows,
            ];
        }
        asort($channels);

        return [
            'periods' => self::PERIODS,
            'channels' => $channels,
            'runs' => $runs,
            'returnReasons' => $this->returnReasons($weeks),
        ];
    }

    /**
     * Returns by channel and reason, labelled; returns without a reason are listed as not specified.
     *
     * @return list<array{channel: string, reason: string, returns: int}>
     */
    private function returnReasons(int $weeks): array
    {
        return app(OfferReturnRepository::class)->summarySince(now()->subWeeks($weeks))
            ->map(static fn (object $row): array => [
                'channel' => (string) $row->channel,
                'reason' => OfferReturnReasonEnum::tryFrom((string) $row->reason)?->label()
                    ?? __('offer_returns.field.none'),
                'returns' => (int) $row->returns,
            ])
            ->all();
    }
}
