<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Widgets;

use App\Enum\Announcement\LevelEnum;
use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\Dashboard;
use App\Filament\Standard\Widgets\AnnouncementsWidget;
use App\Models\Announcement;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class AnnouncementsWidgetTest extends DatabaseTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->withOwnTeam()->standard()->create(['locale' => 'en']);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::auth()->login($this->user);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
    }

    public function testANoticeCanBeHidden(): void
    {
        $announcement = Announcement::factory()->create([
            'text_en' => 'Maintenance tonight',
            'level' => LevelEnum::WARNING,
            'link_url_en' => 'https://example.test/maintenance',
        ]);
        $this->app->setLocale('en');

        Livewire::test(AnnouncementsWidget::class)
            ->assertSee('Maintenance tonight')
            ->assertSeeHtml('href="https://example.test/maintenance"')
            ->assertSeeHtml('rel="noopener noreferrer"')
            ->call('dismiss', $announcement->getKey())
            ->assertDontSee('Maintenance tonight');
    }

    public function testNoticesAppearOnPortalPagesButNotOnTheSignInPage(): void
    {
        Announcement::factory()->create(['text_en' => 'Maintenance tonight', 'text_de' => 'Wartung heute Abend']);
        $team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->user);

        $this->get(Dashboard::getUrl(panel: PanelEnum::STANDARD->value, tenant: $team))
            ->assertOk()
            ->assertSee('Maintenance tonight');

        Filament::auth()->logout();
        $this->get(Filament::getPanel(PanelEnum::STANDARD->value)->getLoginUrl())
            ->assertOk()
            ->assertDontSee('Maintenance tonight')
            ->assertDontSee('Wartung heute Abend');
    }
}
