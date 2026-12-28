<?php

declare(strict_types=1);

namespace App\Filament\Standard\Widgets;

use App\Enum\Help\HelpPageEnum;
use App\Models\HelpLink;
use App\Models\User;
use App\Repository\HelpRepository;
use App\Services\Auth\ImpersonationService;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Livewire\Attributes\Locked;

/**
 * Discreet help links below the heading of a portal page. It is mounted by a render hook and stays
 * out of the dashboard.
 */
final class HelpLinksWidget extends Widget
{
    protected string $view = 'filament.standard.widgets.help-links';

    protected static bool $isLazy = false;

    protected static bool $isDiscovered = false;

    #[Locked]
    public HelpPageEnum $page;

    public function dismiss(int $helpLinkId, HelpRepository $help, ImpersonationService $impersonation): void
    {
        if (!$impersonation->isActive()) {
            $help->dismiss($helpLinkId, $this->user());
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $locale = app()->getLocale();

        return [
            'links' => app(HelpRepository::class)->linksFor($this->page, $this->user())
                ->map(static fn (HelpLink $link): array => [
                    'id' => $link->getKey(),
                    'title' => $link->title($locale),
                    'url' => $link->url($locale),
                    'isNew' => $link->isNew(),
                ])
                ->all(),
        ];
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
