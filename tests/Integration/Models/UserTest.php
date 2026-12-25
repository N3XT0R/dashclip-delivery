<?php

declare(strict_types=1);

namespace Tests\Integration\Models;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Models\Team;
use App\Models\User;
use Filament\Panel;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

/**
 * Integration tests for the User model.
 *
 * Verifies:
 * - display_name accessor logic
 * - persistence of encrypted app authentication fields
 * - email authentication toggling
 * - Filament panel access behavior
 */
final class UserTest extends DatabaseTestCase
{
    public function testResolvesDisplayNameFromSubmittedNameFirst(): void
    {
        $user = User::factory()->create([
            'name' => 'Fallback Name',
            'submitted_name' => 'Submitted Name',
        ]);

        $this->assertSame('Submitted Name', $user->display_name);
    }

    public function testResolvesDisplayNameFromNameWhenSubmittedNameMissing(): void
    {
        $user = User::factory()->create([
            'name' => 'Only Name',
            'submitted_name' => null,
        ]);

        $this->assertSame('Only Name', $user->display_name);
    }

    public function testCanStoreAndRetrieveAppAuthenticationSecret(): void
    {
        $user = User::factory()->create();
        $secret = 'secret-key-123';

        $user->saveAppAuthenticationSecret($secret);

        $this->assertSame($secret, $user->fresh()->getAppAuthenticationSecret());
    }

    public function testCanStoreAndRetrieveAppAuthenticationRecoveryCodes(): void
    {
        $user = User::factory()->create();
        $codes = ['abc', 'def', 'ghi'];

        $user->saveAppAuthenticationRecoveryCodes($codes);

        $this->assertSame($codes, $user->fresh()->getAppAuthenticationRecoveryCodes());
    }

    public function testCanToggleEmailAuthentication(): void
    {
        $user = User::factory()->create(['has_email_authentication' => false]);

        $user->toggleEmailAuthentication(true);
        $this->assertTrue($user->fresh()->hasEmailAuthentication());

        $user->toggleEmailAuthentication(false);
        $this->assertFalse($user->fresh()->hasEmailAuthentication());
    }

    public function testReturnsEmailAsAppAuthenticationHolderName(): void
    {
        $user = User::factory()->create(['email' => 'tester@example.com']);

        $this->assertSame('tester@example.com', $user->getAppAuthenticationHolderName());
    }

    public function testRegularCanAccessPanelReturnsTrue(): void
    {
        $user = User::factory()->standard(GuardEnum::DEFAULT)->create();
        $panel = Panel::make()
            ->id(PanelEnum::STANDARD->value);

        $this->assertTrue($user->canAccessPanel($panel));
    }

    public function testRegularCanAccessPanelAdminReturnsFalse(): void
    {
        $user = User::factory()->standard()->create();

        $panel = Panel::make()
            ->id(PanelEnum::ADMIN->value);

        $this->assertFalse($user->canAccessPanel($panel));
    }

    public function testAdminCanAccessPanelAlwaysReturnsTrue(): void
    {
        $user = User::factory()->admin()->create();

        $panel = Panel::make()
            ->id('irgendwas');

        $this->assertTrue($user->canAccessPanel($panel));
    }

    public function testCanAccessTenantReturnsTrue(): void
    {
        $user = User::factory()
            ->withOwnTeam()
            ->create();

        $this->assertTrue($user->canAccessTenant($user->teams()->first()));
    }

    public function testCanAccessTenantReturnsFalse(): void
    {
        $user = User::factory()
            ->create();
        $team = Team::factory()->create();

        $this->assertFalse($user->canAccessTenant($team));
    }


    public function testGetDefaultTenantReturnsOwnTeam(): void
    {
        $user = User::factory()
            ->withOwnTeam()
            ->create();

        $panel = Panel::make()
            ->id(PanelEnum::STANDARD->value);

        $this->assertSame(
            $user->teams()->first()->getKey(),
            $user->getDefaultTenant($panel)->getKey()
        );
    }

    public function testGetDefaultTenantReturnsNull(): void
    {
        User::unsetEventDispatcher();
        $user = User::factory()
            ->create();

        $panel = Panel::make()
            ->id(PanelEnum::STANDARD->value);

        $this->assertNull($user->getDefaultTenant($panel));
    }


    public function testGetTenantsListsSharedTeamsWithoutThePersonalOne(): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $teams = Team::factory()->count(2)->create();
        $user->teams()->attach($teams->pluck('id')->all());

        $tenants = $user->getTenants(Panel::make()->id(PanelEnum::STANDARD->value));

        $this->assertEqualsCanonicalizing($teams->pluck('id')->all(), $tenants->pluck('id')->all());
    }

    public function testGetTenantsListsThePersonalTeamWhileThereIsNoSharedOne(): void
    {
        $user = User::factory()->withOwnTeam()->create();

        $tenants = $user->getTenants(Panel::make()->id(PanelEnum::STANDARD->value));

        $this->assertCount(1, $tenants);
        $this->assertTrue($tenants->first()->is_personal);
    }

    public function testTeamRolesMorphToManyReturnsAssignedRoles(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->create();
        $role = \App\Models\Role::factory()->create();

        $user->teamRoles()->attach($role->getKey());

        $roles = $user->teamRoles;

        $this->assertTrue($roles->contains(fn ($assignedRole) => $assignedRole->is($role)));
        $this->assertSame(
            $user->getKey(),
            (int) $roles->firstWhere('id', $role->getKey())->pivot->model_id
        );
    }

    public function testTeamRolesCarryTheTeamOfTheAssignmentWhenTeamPermissionsAreEnabled(): void
    {
        config(['permission.teams' => true]);
        $user = User::factory()->create();

        $this->assertContains('team_id', $user->teamRoles()->getPivotColumns());
    }

    public function testTeamRolesCarryNoTeamWhenTeamPermissionsAreDisabled(): void
    {
        config(['permission.teams' => false]);
        $user = User::factory()->create();

        $this->assertNotContains('team_id', $user->teamRoles()->getPivotColumns());
    }

    public function testMailConfigsReturnsConfigsForUser(): void
    {
        $user = User::factory()->create();
        $configs = \App\Models\UserMailConfig::factory()->count(2)->forUser($user)->create();

        $this->assertCount(2, $user->mailConfigs);
        $this->assertEqualsCanonicalizing($configs->pluck('key')->all(), $user->mailConfigs->pluck('key')->all());
    }

    public function testRecordLoginSetsLastLoginAtAndResetsReminderTimestamp(): void
    {
        Carbon::setTestNow('2026-08-15 10:00:00');

        $user = User::factory()->create();
        $user->markInactivityReminderSent();
        $this->assertNotNull($user->fresh()->last_login_reminder_sent_at);

        $user->recordLogin();

        $fresh = $user->fresh();
        $this->assertTrue($fresh->last_login_at->equalTo(Carbon::now()));
        $this->assertNull($fresh->last_login_reminder_sent_at);
    }

    public function testMarkInactivityReminderSentSetsTimestamp(): void
    {
        Carbon::setTestNow('2026-08-15 10:00:00');

        $user = User::factory()->create();
        $user->markInactivityReminderSent();

        $this->assertTrue($user->fresh()->last_login_reminder_sent_at->equalTo(Carbon::now()));
    }

    public function testLastLoginColumnsAreCastToDatetime(): void
    {
        $user = User::factory()->create([
            'last_login_at' => '2026-08-01 09:00:00',
            'last_login_reminder_sent_at' => '2026-08-05 09:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $user->last_login_at);
        $this->assertInstanceOf(Carbon::class, $user->last_login_reminder_sent_at);
    }

    public function testPreferredLocaleReturnsStoredLocale(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->assertSame('en', $user->preferredLocale());
    }

    public function testPreferredLocaleFallsBackToAppDefaultWhenNull(): void
    {
        $user = User::factory()->create(['locale' => null]);

        $this->assertSame(config('app.locale'), $user->preferredLocale());
    }

    public function testLocaleIsMassAssignable(): void
    {
        $user = User::factory()->make();
        $user->fill(['locale' => 'en']);

        $this->assertSame('en', $user->locale);
    }

    public function testImplementsOAuthenticatableContract(): void
    {
        $this->assertInstanceOf(
            \Laravel\Passport\Contracts\OAuthenticatable::class,
            new User()
        );
    }

    public function testImplementsHasPassportScopeGrantsInterface(): void
    {
        $this->assertInstanceOf(
            \N3XT0R\LaravelPassportAuthorizationCore\Models\Concerns\HasPassportScopeGrantsInterface::class,
            new User()
        );
    }

    public function testPassportScopeGrantsReturnsMorphManyRelation(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\MorphMany::class,
            $user->passportScopeGrants()
        );
    }
}
