<?php

declare(strict_types=1);

namespace App\Filament\Standard\Widgets;

use App\Models\Announcement;
use App\Models\User;
use App\Services\AnnouncementService;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/**
 * Notices of the administrators above every portal page. It is mounted by a render hook and stays
 * out of the dashboard.
 */
final class AnnouncementsWidget extends Widget
{
    protected string $view = 'filament.standard.widgets.announcements';

    protected static bool $isLazy = false;

    protected static bool $isDiscovered = false;

    public function dismiss(int $announcementId, AnnouncementService $service): void
    {
        $service->dismiss($announcementId, $this->user());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $locale = app()->getLocale();

        return [
            'announcements' => app(AnnouncementService::class)
                ->visibleFor($this->user())
                ->map(static fn (Announcement $announcement): array => [
                    'id' => $announcement->getKey(),
                    'text' => $announcement->text($locale),
                    'url' => $announcement->linkUrl($locale),
                    'color' => $announcement->level->getColor(),
                    'icon' => $announcement->level->getIcon(),
                    'level' => $announcement->level->getLabel(),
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
