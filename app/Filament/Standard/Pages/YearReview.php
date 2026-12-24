<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages;

use App\Models\Team;
use App\Models\User;
use App\Services\SubmissionYearReviewService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * The submitter's private review of a calendar year in the selected team.
 */
final class YearReview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'nav.media';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.standard.pages.year-review';

    public int $year = 0;

    public static function getNavigationLabel(): string
    {
        return __('year_review.navigation_label');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __(static::$navigationGroup);
    }

    public function getTitle(): string
    {
        return __('year_review.navigation_label');
    }

    public function mount(): void
    {
        $this->year = $this->years()[0];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'years' => $this->years(),
            'review' => app(SubmissionYearReviewService::class)
                ->review($this->user(), $this->team(), $this->selectedYear()),
        ];
    }

    /** The chosen year, or the newest one when the choice is not offered. */
    private function selectedYear(): int
    {
        $years = $this->years();

        return in_array($this->year, $years, true) ? $this->year : $years[0];
    }

    /**
     * @return list<int>
     */
    private function years(): array
    {
        return app(SubmissionYearReviewService::class)->selectableYears($this->user(), $this->team());
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }

    private function team(): Team
    {
        /** @var Team */
        return Filament::getTenant();
    }
}
