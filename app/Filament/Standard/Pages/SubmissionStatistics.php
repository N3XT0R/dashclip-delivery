<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages;

use App\Models\Team;
use App\Models\User;
use App\Services\SubmissionStatisticsService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Submitted, offered and downloaded videos of the signed-in submitter in the selected team.
 */
class SubmissionStatistics extends Page implements HasForms
{
    use InteractsWithForms;

    /** Weeks shown when the page opens. */
    private const int DEFAULT_WEEKS = 12;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'nav.media';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.standard.pages.submission-statistics';

    /** @var array{from?: string|null, until?: string|null}|null */
    public ?array $period = [];

    public static function getNavigationLabel(): string
    {
        return __('statistics.navigation_label');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __(static::$navigationGroup);
    }

    public function getTitle(): string
    {
        return __('statistics.title');
    }

    public function mount(): void
    {
        $this->form->fill([
            'from' => today()->subWeeks(self::DEFAULT_WEEKS)->toDateString(),
            'until' => today()->toDateString(),
        ]);
    }

    /**
     * @param Schema $schema
     * @return Schema
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('from')
                    ->label(__('statistics.period.from'))
                    ->required()
                    ->live()
                    ->maxDate(fn (Get $get): ?string => $get('until')),
                DatePicker::make('until')
                    ->label(__('statistics.period.until'))
                    ->required()
                    ->live()
                    ->minDate(fn (Get $get): ?string => $get('from')),
            ])
            ->columns(2)
            ->statePath('period');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$from, $until] = $this->selectedPeriod();
        /** @var User $user */
        $user = Filament::auth()->user();
        /** @var Team $team */
        $team = Filament::getTenant();

        return [
            'statistics' => app(SubmissionStatisticsService::class)->summarize($user, $team, $from, $until),
        ];
    }

    /**
     * The chosen period, oldest day first, also while one date is being changed.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function selectedPeriod(): array
    {
        $from = CarbonImmutable::parse($this->period['from'] ?? today()->subWeeks(self::DEFAULT_WEEKS));
        $until = CarbonImmutable::parse($this->period['until'] ?? today());

        return $from <= $until ? [$from, $until] : [$until, $from];
    }
}
