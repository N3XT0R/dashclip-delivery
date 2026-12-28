<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Pages\Teams;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\Auth\EditTenantProfile;
use App\Filament\Standard\Pages\Auth\RegisterTeam;
use App\Filament\Standard\Pages\TeamMembers;
use App\Mail\TeamInvitationMail;
use App\Models\Channel;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use App\Exceptions\Team\TeamMembershipNotAllowedException;
use App\Services\Team\TeamMembershipService;
use Tests\DatabaseTestCase;

final class TeamPagesTest extends DatabaseTestCase
{
    private User $owner;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->owner = User::factory()->withOwnTeam()->create(['name' => 'Papa']);
        $this->team = $this->app->make(TeamRepository::class)->createTeamForOwner($this->owner, 'Familie Müller');
        $this->signIn($this->owner, $this->team);
    }

    public function testOwnerSeesMembersAndInvitesSomeone(): void
    {
        Livewire::test(TeamMembers::class)
            ->assertCanSeeTableRecords([$this->owner])
            ->assertSee(__('teams.members.roles.owner'))
            ->assertSee(__('teams.members.no_invitations'))
            ->assertTableActionHidden('leave')
            ->callTableAction('invite', data: ['email' => 'mama@example.com'])
            ->assertNotified(__('teams.notifications.invited', ['email' => 'mama@example.com']))
            ->assertSee('mama@example.com');

        Mail::assertQueued(TeamInvitationMail::class);
        $this->assertSame(__('teams.members.title'), (new TeamMembers())->getTitle());
        $this->assertSame(__('teams.members.navigation_label'), TeamMembers::getNavigationLabel());
        $this->assertSame(__('nav.settings'), TeamMembers::getNavigationGroup());
    }

    public function testInvitingAMemberAgainIsReported(): void
    {
        $member = User::factory()->create(['email' => 'mama@example.com']);
        $this->team->users()->attach($member);

        Livewire::test(TeamMembers::class)
            ->callTableAction('invite', data: ['email' => 'mama@example.com'])
            ->assertNotified(__('teams.errors.already_member'));
    }

    public function testOwnerRevokesAnOpenInvitation(): void
    {
        $invitation = TeamInvitation::factory()->for($this->team)->create(['email' => 'mama@example.com']);

        Livewire::test(TeamMembers::class)
            ->call('revokeInvitation', $invitation->getKey())
            ->assertDontSee('mama@example.com');

        $this->assertModelMissing($invitation);
    }

    public function testOwnerRemovesAMemberButCannotRemoveThemselves(): void
    {
        $member = User::factory()->create(['name' => 'Mama']);
        $this->team->users()->attach($member);

        Livewire::test(TeamMembers::class)
            ->assertTableActionHidden('remove', $this->owner)
            ->callTableAction('remove', $member)
            ->assertNotified(__('teams.notifications.removed', ['name' => 'Mama']));

        $this->assertFalse($this->team->users()->whereKey($member->getKey())->exists());
    }

    public function testOwnerHandsTheTeamOverToAMemberOnly(): void
    {
        $member = User::factory()->create(['submitted_name' => 'Mama']);
        $this->team->users()->attach($member);

        Livewire::test(TeamMembers::class)
            ->assertTableActionHidden('transfer', $this->owner)
            ->callTableAction('transfer', $member)
            ->assertNotified(__('teams.notifications.transferred', ['name' => 'Mama']))
            ->assertTableActionHidden('transfer', $member);

        $this->assertSame($member->getKey(), $this->team->refresh()->owner_id);
        $this->assertTrue($this->team->users()->whereKey($this->owner->getKey())->exists());

        $this->expectExceptionObject(new TeamMembershipNotAllowedException('teams.errors.transfer_to_member'));
        $this->app->make(TeamMembershipService::class)
            ->transferOwnership($this->team, $member, User::factory()->create());
    }

    public function testMemberLeavesAndCannotManageTheTeam(): void
    {
        $member = User::factory()->withOwnTeam()->create();
        $this->team->users()->attach($member);
        $invitation = TeamInvitation::factory()->for($this->team)->create();
        $this->signIn($member, $this->team);

        Livewire::test(TeamMembers::class)
            ->assertTableActionHidden('invite')
            ->assertTableActionHidden('remove', $this->owner)
            ->call('revokeInvitation', $invitation->getKey())
            ->callTableAction('leave')
            ->assertNotified(__('teams.notifications.left', ['team' => 'Familie Müller']))
            ->assertRedirect();

        $this->assertFalse($this->team->users()->whereKey($member->getKey())->exists());
        $this->assertModelExists($invitation);
        $this->assertFalse(EditTenantProfile::canView($this->team));
    }

    public function testOwnerSetsTheSharedSubmitterName(): void
    {
        Livewire::test(EditTenantProfile::class)
            ->fillForm(['name' => 'Familie Müller', 'display_name' => 'Die Müllers', 'use_shared_name' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Die Müllers', $this->team->refresh()->sharedSubmitterName());
        $this->assertSame(__('filament.standard.profile.label'), EditTenantProfile::getLabel());
    }

    public function testOwnerDeletesAnEmptyTeamButNotThePersonalOne(): void
    {
        Livewire::test(EditTenantProfile::class)
            ->callAction('delete_team')
            ->assertNotified(__('teams.notifications.deleted'))
            ->assertRedirect();
        $this->assertModelMissing($this->team);

        $personal = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->owner);
        $this->signIn($this->owner, $personal);
        Livewire::test(EditTenantProfile::class)
            ->assertActionHidden('delete_team');
        $this->assertModelExists($personal);
    }

    public function testTeamWithVideosIsNotDeleted(): void
    {
        Video::factory()->create(['team_id' => $this->team->getKey()]);

        Livewire::test(EditTenantProfile::class)
            ->callAction('delete_team')
            ->assertNotified(__('teams.errors.has_videos'));

        $this->assertModelExists($this->team);
    }

    public function testSubmitterCreatesAFurtherTeam(): void
    {
        Livewire::test(RegisterTeam::class)
            ->fillForm(['name' => 'Dashcam WG', 'display_name' => 'WG Berlin'])
            ->call('register')
            ->assertHasNoFormErrors();

        $created = Team::query()->where('name', 'Dashcam WG')->sole();
        $this->assertSame('WG Berlin', $created->display_name);
        $this->assertSame($this->owner->getKey(), $created->owner_id);
        $this->assertTrue($created->users()->whereKey($this->owner->getKey())->exists());
        $this->assertTrue(RegisterTeam::canView());
        $this->assertSame(__('teams.register.label'), RegisterTeam::getLabel());
    }

    public function testNewTeamTakesOverThePersonalVideosAndChannelsWhenAsked(): void
    {
        $personal = $this->personalTeam();
        $videos = Video::factory()->count(2)->create(['team_id' => $personal->getKey()]);
        $channel = Channel::factory()->create();
        $personal->channelAssignments()->create(['channel_id' => $channel->getKey(), 'quota' => 4]);

        Livewire::test(RegisterTeam::class)
            ->assertFormFieldVisible('take_over_videos')
            ->assertSee(trans_choice('teams.fields.take_over_videos', 2, ['count' => 2]))
            ->fillForm(['name' => 'Dashcam WG', 'take_over_videos' => true])
            ->call('register')
            ->assertHasNoFormErrors();

        $created = Team::query()->where('name', 'Dashcam WG')->sole();
        $this->assertEqualsCanonicalizing($videos->modelKeys(), Video::query()->where('team_id', $created->getKey())->pluck('id')->all());
        $this->assertSame($channel->getKey(), $created->channelAssignments()->sole()->channel_id);
        $this->assertSame($created->getKey(), $this->owner->refresh()->current_team_id);
    }

    public function testPersonalVideosStayWithoutTakingThemOver(): void
    {
        $personal = $this->personalTeam();
        $video = Video::factory()->create(['team_id' => $personal->getKey()]);

        Livewire::test(RegisterTeam::class)
            ->fillForm(['name' => 'Dashcam WG'])
            ->call('register')
            ->assertHasNoFormErrors();

        $this->assertSame($personal->getKey(), $video->refresh()->team_id);
    }

    public function testTakeOverIsNotOfferedWithoutPersonalVideos(): void
    {
        Livewire::test(RegisterTeam::class)
            ->assertFormFieldHidden('take_over_videos');
    }

    public function testMembersPageOfThePersonalTeamOffersCreatingATeam(): void
    {
        $this->signIn($this->owner, $this->personalTeam());

        Livewire::test(TeamMembers::class)
            ->assertSee(__('teams.members.personal_heading'))
            ->assertSee(__('teams.register.label'))
            ->assertDontSee(__('teams.members.invitations_heading'));
    }

    public function testTeamMenuListsSharedTeamsOnlyAndRemembersTheOpenedOne(): void
    {
        $this->get(Filament::getUrl($this->team))
            ->assertOk()
            ->assertSee('fi-tenant-menu', false)
            ->assertDontSee($this->personalTeam()->name);

        $this->assertSame($this->team->getKey(), $this->owner->refresh()->current_team_id);
    }

    public function testWithoutASharedTeamTheUserMenuOffersCreatingOne(): void
    {
        $this->team->delete();
        $this->signIn($this->owner->refresh(), $this->personalTeam());

        $this->get(Filament::getUrl($this->personalTeam()))
            ->assertOk()
            ->assertDontSee('fi-tenant-menu-trigger', false)
            ->assertSee(Filament::getTenantRegistrationUrl(), false);
    }

    private function personalTeam(): Team
    {
        return $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->owner);
    }

    private function signIn(User $user, Team $team): void
    {
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($team, true);
        Filament::auth()->login($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);
    }
}
