<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\DTO\Distribution\DistributionComparisonDto;
use App\Exceptions\Distribution\DistributionAlreadyRunningException;
use App\Filament\Admin\Resources\Batches\BatchResource;
use App\Models\Channel;
use App\Repository\ChannelRepository;
use App\Services\DistributionSimulationService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Compares a distribution with the current weekly quotas and one with changed quotas, without
 * changing anything.
 */
final class DistributionSimulation extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected string $view = 'filament.admin.pages.distribution-simulation';

    /** @var array<int, int|string|null> scenario weekly quota by channel id */
    public array $quotas = [];

    /**
     * @var array{data_at: string, totals: array<string, array{current: int, scenario: int}>,
     *     channels: list<array{name: string, quota: int, scenario_quota: int, current: int, scenario: int}>}|null
     */
    public ?array $comparison = null;

    public static function canAccess(): bool
    {
        return BatchResource::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('distribution.simulation.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('filament.admin.navigation.system');
    }

    public function getTitle(): string
    {
        return self::getNavigationLabel();
    }

    public function mount(): void
    {
        $this->quotas = app(ChannelRepository::class)->getActiveChannels()
            ->mapWithKeys(static fn (Channel $channel): array => [$channel->getKey() => (int) $channel->weekly_quota])
            ->all();
    }

    public function simulate(): void
    {
        $quotas = array_map(static fn (int|string|null $quota): int => max(0, (int) $quota), $this->quotas);

        try {
            $this->comparison = $this->present(app(DistributionSimulationService::class)->compare($quotas));
        } catch (DistributionAlreadyRunningException) {
            Notification::make()->danger()->title(__('distribution.simulation.running'))->send();
        }
    }

    /**
     * @return array{data_at: string, totals: array<string, array{current: int, scenario: int}>,
     *     channels: list<array{name: string, quota: int, scenario_quota: int, current: int, scenario: int}>}
     */
    private function present(DistributionComparisonDto $comparison): array
    {
        $totals = [];
        foreach ($comparison->current->totals as $outcome => $count) {
            $totals[$outcome] = ['current' => $count, 'scenario' => $comparison->scenario->totals[$outcome]];
        }

        $channels = [];
        foreach ($comparison->channels as $id => $channel) {
            $channels[] = [
                ...$channel,
                'current' => $comparison->current->offersOf($id),
                'scenario' => $comparison->scenario->offersOf($id),
            ];
        }

        return [
            'data_at' => $comparison->dataAt->format('d.m.Y H:i:s'),
            'totals' => $totals,
            'channels' => $channels,
        ];
    }

    /**
     * @return array{channels: array<int, string>}
     */
    protected function getViewData(): array
    {
        return [
            'channels' => app(ChannelRepository::class)->getActiveChannels()->pluck('name', 'id')->all(),
        ];
    }
}
