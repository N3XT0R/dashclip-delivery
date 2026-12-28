<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard;

use App\Enum\Guard\GuardEnum;
use App\Enum\Help\HelpPageEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\HelpSearch;
use App\Filament\Standard\Pages\TeamMembers;
use App\Filament\Standard\Resources\VideoResource;
use App\Filament\Standard\Widgets\HelpLinksWidget;
use App\Models\HelpLink;
use App\Models\HelpSection;
use App\Models\User;
use App\Repository\TeamRepository;
use App\Services\Auth\ImpersonationService;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class PortalHelpTest extends DatabaseTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->withOwnTeam()->standard()->create(['locale' => 'en']);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->user), true);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
        $this->app->setLocale('en');
    }

    public function testPagesLinkTheirGuideInTheLanguageOfTheUser(): void
    {
        $this->get(TeamMembers::getUrl())->assertOk()
            ->assertSee('https://help.dashclip-delivery.net/en/teams')
            ->assertDontSee('https://help.dashclip-delivery.net/en/webhooks');

        $this->user->update(['locale' => 'de']);
        $this->get(VideoResource::getUrl('create'))->assertOk()
            ->assertSee('https://help.dashclip-delivery.net/upload-video');
    }

    public function testAPageWithoutALinkShowsNoHelp(): void
    {
        HelpLink::query()->delete();

        $this->get(TeamMembers::getUrl())->assertOk()->assertDontSee('help.dashclip-delivery.net/en/teams');
    }

    public function testEveryPageNamesExistingClassesAndALabel(): void
    {
        foreach (HelpPageEnum::cases() as $page) {
            self::assertNotSame('help.pages.' . $page->value, $page->getLabel());
            foreach ($page->pageClasses() as $class) {
                self::assertTrue(class_exists($class), $class);
            }
        }
    }

    public function testANewHintCanBeHiddenAndBecomesOrdinaryHelpLater(): void
    {
        $this->travelTo('2027-01-04 10:00:00');
        $link = $this->newLink();

        Livewire::test(HelpLinksWidget::class, ['page' => HelpPageEnum::UPLOAD])
            ->assertSee('Upload several videos')
            ->assertSee('New')
            ->call('dismiss', $link->getKey())
            ->assertDontSee('Upload several videos');

        $this->travelTo('2027-02-01 10:00:00');
        Livewire::test(HelpLinksWidget::class, ['page' => HelpPageEnum::UPLOAD])
            ->assertSee('Upload several videos')
            ->assertDontSeeHtml('wire:click="dismiss(' . $link->getKey());
    }

    public function testAnImpersonatingAdministratorHidesNothingForTheUser(): void
    {
        $link = $this->newLink();
        $this->startSession();
        $this->app->make(ImpersonationService::class)->stop();
        $this->app->make(ImpersonationService::class)->start(User::factory()->admin()->create(), $this->user);

        Livewire::test(HelpLinksWidget::class, ['page' => HelpPageEnum::UPLOAD])
            ->call('dismiss', $link->getKey())
            ->assertSee('Upload several videos');
    }

    public function testTheSearchPageLeadsToTheSection(): void
    {
        HelpSection::query()->create([
            'locale' => 'en',
            'url' => 'https://help.example.test/en/upload#zebra',
            'page_title' => 'Upload a video',
            'heading' => 'Zebracrossing',
            'content' => 'Mark the section.',
        ]);

        $this->get(HelpSearch::getUrl())->assertOk()->assertSee(__('help.search.title'));
        Livewire::test(HelpSearch::class)
            ->assertDontSee('Nothing found')
            ->set('term', 'zebracross')
            ->assertSee('1 result')
            ->assertSee('Zebracrossing')
            ->assertSeeHtml('href="https://help.example.test/en/upload#zebra"')
            ->set('term', 'zebracrossing nowhere')
            ->assertSee('Nothing found');
    }

    private function newLink(): HelpLink
    {
        return HelpLink::factory()->create([
            'title_en' => 'Upload several videos',
            'new_until' => now()->addWeeks(2),
        ]);
    }
}
