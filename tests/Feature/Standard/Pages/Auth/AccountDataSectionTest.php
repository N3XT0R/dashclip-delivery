<?php

declare(strict_types=1);

namespace Tests\Feature\Standard\Pages\Auth;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\Auth\EditProfile;
use App\Jobs\BuildAccountExportJob;
use App\Models\User;
use App\Repository\TeamRepository;
use App\Services\Auth\ImpersonationService;
use App\Services\Passkeys\CeremonyService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\DatabaseTestCase;
use Tests\Support\SoftwareAuthenticator;

final class AccountDataSectionTest extends DatabaseTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('en');
        $this->startSession();
        $this->user = User::factory()->standard()->create(['password' => 'correct-password']);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
    }

    public function testTheExportIsPreparedInTheBackground(): void
    {
        Queue::fake();

        $this->profile()->callAction($this->action('exportAccountData'))->assertNotified(__('account.export.started'));

        Queue::assertPushed(
            BuildAccountExportJob::class,
            fn (BuildAccountExportJob $job): bool => $job->user->is($this->user),
        );
    }

    public function testDeletingNeedsTheCurrentPasswordAndSignsOut(): void
    {
        $page = $this->profile();
        $page->callAction($this->action('deleteAccount'), ['currentPassword' => 'wrong'])
            ->assertHasFormErrors(['currentPassword']);
        self::assertNull($this->user->refresh()->anonymized_at);

        $page->setActionData(['currentPassword' => 'correct-password'])
            ->callMountedAction()
            ->assertRedirect(Filament::getLoginUrl());

        self::assertNotNull($this->user->refresh()->anonymized_at);
        $this->assertGuest(GuardEnum::STANDARD->value);
    }

    public function testAPasskeyConfirmsTheDeletionInsteadOfThePassword(): void
    {
        $rpId = (string) config('passkeys.relying_party.id');
        $authenticator = new SoftwareAuthenticator($rpId, 'https://' . $rpId);
        $ceremonies = $this->app->make(CeremonyService::class);
        $guard = GuardEnum::STANDARD->value;
        $registration = $ceremonies->begin($this->user, $guard, 'register');
        $ceremonies->register($this->user, $guard, json_encode([
            'token' => $registration['token'],
            'credential' => $authenticator->create($registration['options']),
        ], JSON_THROW_ON_ERROR), 'Laptop');

        $page = $this->profile()
            ->mountAction($this->action('deleteAccount'))
            ->setActionData(['method' => 'passkey', 'assertion' => '{}'])
            ->callMountedAction()
            ->assertHasFormErrors(['assertion']);
        self::assertNull($this->user->refresh()->anonymized_at);

        $challenge = $ceremonies->begin($this->user, $guard, 'challenge');
        $page->setActionData(['method' => 'passkey', 'assertion' => json_encode([
            'token' => $challenge['token'],
            'credential' => $authenticator->get($challenge['options']),
        ], JSON_THROW_ON_ERROR)])->callMountedAction();

        self::assertNotNull($this->user->refresh()->anonymized_at);
    }

    public function testOwnersOfASharedTeamSeeWhatToDoFirst(): void
    {
        $team = $this->app->make(TeamRepository::class)->createTeamForOwner($this->user, 'Road crew');
        $team->users()->attach(User::factory()->standard()->create());

        $this->profile()
            ->mountAction($this->action('deleteAccount'))
            ->assertMountedActionModalSee('Road crew')
            ->assertMountedActionModalDontSee(__('account.delete.password'))
            ->callMountedAction()
            ->assertNotified(__('account.delete.errors.teams'));

        self::assertNull($this->user->refresh()->anonymized_at);
    }

    public function testAnImpersonatingAdministratorSeesNeitherAction(): void
    {
        $administrator = User::factory()->admin()->create();
        $this->app->make(ImpersonationService::class)->stop();
        $this->app->make(ImpersonationService::class)->start($administrator, $this->user);

        $this->profile()->assertDontSee(__('account.export.action'))->assertDontSee(__('account.delete.action'));
    }

    private function profile(): Testable
    {
        return Livewire::test(EditProfile::class)->assertSuccessful();
    }

    private function action(string $name): TestAction
    {
        return TestAction::make($name)->schemaComponent(schema: 'content');
    }
}
