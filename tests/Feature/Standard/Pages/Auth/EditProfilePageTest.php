<?php

declare(strict_types=1);

namespace Tests\Feature\Standard\Pages\Auth;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\Auth\EditProfile;
use App\Filament\Standard\Pages\Dashboard;
use App\Models\Team;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Tests\DatabaseTestCase;

/**
 * Verifies that the standard profile page renders inside the full panel layout.
 */
final class EditProfilePageTest extends DatabaseTestCase
{
    public function testProfileRendersInPanelLayoutScopedToOwnTeam(): void
    {
        $user = User::factory()->standard()->create();
        $team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($user);
        $this->assertNotNull($team);

        $this->actingAs($user, GuardEnum::STANDARD->value)
            ->get(route('filament.standard.auth.profile'))
            ->assertOk()
            ->assertSee('fi-sidebar', false)
            ->assertDontSee('fi-simple-layout', false)
            ->assertSee(Dashboard::getUrl(panel: 'standard', tenant: $team), false);
    }

    public function testProfileFallsBackToSimpleLayoutWithoutTeam(): void
    {
        $user = User::factory()->standard()->create();
        $user->teams()->detach();
        Team::query()->where('owner_id', $user->getKey())->delete();

        $this->actingAs($user, GuardEnum::STANDARD->value)
            ->get(route('filament.standard.auth.profile'))
            ->assertOk()
            ->assertSee('fi-simple-layout', false)
            ->assertDontSee('fi-sidebar', false);
    }

    public function testProfileCanBeSavedInPanelLayout(): void
    {
        $user = User::factory()->standard()->create(['name' => 'Original Name', 'submitted_name' => 'Original Submitted']);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        $this->actingAs($user, GuardEnum::STANDARD->value);

        Livewire::test(EditProfile::class)
            ->assertSuccessful()
            ->fillForm(['name' => 'Updated Name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Updated Name', $user->refresh()->name);
    }

    public function testDeferredPanelRequestsOfTheProfileKeepTheDefaultTeam(): void
    {
        $this->actingAs(User::factory()->standard()->create(), GuardEnum::STANDARD->value);

        $this->loadDeferredNotifications(route('filament.standard.auth.profile'))->assertOk();
    }

    public function testDeferredPanelRequestsOfAnotherTeamKeepThatTeam(): void
    {
        $user = User::factory()->standard()->create();
        $otherTeam = Team::factory()->create(['owner_id' => $user->getKey()]);
        $otherTeam->users()->attach($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);

        $this->loadDeferredNotifications(Dashboard::getUrl(panel: 'standard', tenant: $otherTeam))->assertOk();
    }

    /**
     * Replays the request the browser sends right after the page rendered: the database
     * notifications in the panel layout are loaded afterwards.
     */
    private function loadDeferredNotifications(string $url): TestResponse
    {
        $html = $this->get($url)->assertOk()->getContent();
        $found = preg_match(
            '/<div[^>]*wire:snapshot="([^"]+)"[^>]*x-intersect="\$wire.__lazyLoad\(&#039;([^&]+)&#039;\)"/',
            (string) $html,
            $matches,
        );
        $this->assertSame(1, $found, 'The page has no deferred notifications component.');

        return $this->withHeaders(['X-Livewire' => '1', 'Referer' => $url])->postJson(
            app(HandleRequests::class)->getUpdateUri(),
            [
                '_token' => csrf_token(),
                'components' => [[
                    'snapshot' => html_entity_decode($matches[1], ENT_QUOTES),
                    'updates' => (object) [],
                    'calls' => [['path' => '', 'method' => '__lazyLoad', 'params' => [$matches[2]]]],
                ]],
            ],
        );
    }
}
