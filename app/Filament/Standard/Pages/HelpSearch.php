<?php

declare(strict_types=1);

namespace App\Filament\Standard\Pages;

use App\Services\Help\HelpSearchService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Searches help texts and blog articles; every hit leads straight to its section.
 */
final class HelpSearch extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 99;

    protected static ?string $slug = 'help';

    protected string $view = 'filament.standard.pages.help-search';

    #[Url(as: 'q')]
    public string $term = '';

    public static function getNavigationLabel(): string
    {
        return __('help.search.navigation_label');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('nav.settings');
    }

    public function getTitle(): string
    {
        return __('help.search.title');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'hits' => app(HelpSearchService::class)->search($this->term, app()->getLocale()),
            'isSearching' => mb_strlen(trim($this->term)) >= HelpSearchService::MIN_LENGTH,
            'site' => rtrim((string) config('services.help.url'), '/') . (app()->getLocale() === 'de' ? '/' : '/en/'),
        ];
    }
}
