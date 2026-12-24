<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Services\StorageForecastService;
use App\Services\SystemHealthService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Storage, storage forecast, queue and scheduled process state, for the people who may also see the job dashboard.
 */
final class SystemHealth extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected string $view = 'filament.admin.pages.system-health';

    public static function canAccess(): bool
    {
        return Gate::allows('viewHorizon');
    }

    public static function getNavigationLabel(): string
    {
        return __('health.title');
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
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'health' => app(SystemHealthService::class)->snapshot(),
            'forecasts' => app(StorageForecastService::class)->forecast(),
            'horizonDays' => StorageForecastService::HORIZON_DAYS,
            'estimateDays' => StorageForecastService::ESTIMATE_DAYS,
        ];
    }
}
