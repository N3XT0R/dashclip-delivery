<?php

declare(strict_types=1);

namespace Tests\Integration\Repository;

use App\Models\Channel;
use App\Models\Team;
use App\Models\User;
use App\Repository\TeamRepository;
use Tests\DatabaseTestCase;

class TeamRepositoryTest extends DatabaseTestCase
{
    protected TeamRepository $teamRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teamRepository = $this->app->make(TeamRepository::class);
    }

    public function testGetDefaultTeamForUserReturnsOwnTeam(): void
    {
        User::unsetEventDispatcher();
        $user = User::factory()
            ->withOwnTeam()
            ->create();
        $team = $user->teams()->first();

        $this->assertSame($team->getKey(), $this->teamRepository->getDefaultTeamForUser($user)->getKey());
    }

    public function testDefaultTeamIsThePersonalOneEvenWhenAFurtherTeamComesFirst(): void
    {
        $user = User::withoutEvents(static fn (): User => User::factory()->create());
        $further = $this->teamRepository->createTeamForOwner($user, 'Family');
        $personal = $this->teamRepository->createOwnTeamForUser($user);

        $this->assertTrue($personal->is_personal);
        $this->assertFalse($further->refresh()->is_personal);
        $this->assertTrue($this->teamRepository->getDefaultTeamForUser($user)->is($personal));
    }

    public function testWorkingTeamIsThePersonalOneWithoutASharedTeam(): void
    {
        $user = User::factory()->withOwnTeam()->create();

        $working = $this->teamRepository->getWorkingTeamForUser($user);

        $this->assertTrue($working->is_personal);
        $this->assertFalse($this->teamRepository->hasSharedTeam($user));
        $this->assertTrue($this->teamRepository->getSwitchableTeamsForUser($user)->sole()->is($working));
    }

    public function testWorkingTeamIsTheNewestSharedTeamUntilOneIsRemembered(): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $older = $this->teamRepository->createTeamForOwner($user, 'Familie Müller');
        $newer = $this->teamRepository->createTeamForOwner($user, 'Dashcam WG');

        $this->assertTrue($this->teamRepository->hasSharedTeam($user));
        $this->assertTrue($this->teamRepository->getWorkingTeamForUser($user)->is($newer));

        $this->teamRepository->rememberCurrentTeam($user, $older);

        $this->assertSame($older->getKey(), $user->refresh()->current_team_id);
        $this->assertTrue($this->teamRepository->getWorkingTeamForUser($user)->is($older));
        $this->assertEqualsCanonicalizing(
            [$older->getKey(), $newer->getKey()],
            $this->teamRepository->getSwitchableTeamsForUser($user)->modelKeys()
        );
    }

    public function testPersonalTeamIsNeverRemembered(): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $shared = $this->teamRepository->createTeamForOwner($user, 'Familie Müller');
        $this->teamRepository->rememberCurrentTeam($user, $shared);

        $this->teamRepository->rememberCurrentTeam($user, $this->teamRepository->getDefaultTeamForUser($user));

        $this->assertSame($shared->getKey(), $user->refresh()->current_team_id);
    }

    public function testWorkingTeamFallsBackWhenTheRememberedTeamWasLeft(): void
    {
        $owner = User::factory()->withOwnTeam()->create();
        $member = User::factory()->withOwnTeam()->create();
        $family = $this->teamRepository->createTeamForOwner($owner, 'Familie Müller');
        $family->users()->attach($member);
        $this->teamRepository->rememberCurrentTeam($member, $family);

        $family->users()->detach($member);

        $this->assertTrue($this->teamRepository->getWorkingTeamForUser($member->refresh())->is_personal);
    }

    public function testRememberedTeamIsClearedWhenItIsDeleted(): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $shared = $this->teamRepository->createTeamForOwner($user, 'Familie Müller');
        $this->teamRepository->rememberCurrentTeam($user, $shared);

        $shared->delete();

        $this->assertNull($user->refresh()->current_team_id);
        $this->assertTrue($this->teamRepository->getWorkingTeamForUser($user)->is_personal);
    }

    public function testCopyChannelSelectionGivesTheNewTeamTheSameChannelsAndQuotas(): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $personal = $this->teamRepository->getDefaultTeamForUser($user);
        $channel = Channel::factory()->create();
        $personal->channelAssignments()->create(['channel_id' => $channel->getKey(), 'quota' => 7]);
        $shared = $this->teamRepository->createTeamForOwner($user, 'Familie Müller');

        $this->teamRepository->copyChannelSelection($personal, $shared);

        $copy = $shared->channelAssignments()->sole();
        $this->assertSame($channel->getKey(), $copy->channel_id);
        $this->assertSame(7, $copy->quota);
        $this->assertSame(1, $personal->channelAssignments()->count());
    }

    public function testGetDefaultTeamForUserReturnsNull(): void
    {
        User::unsetEventDispatcher();
        $user = User::factory()
            ->create();

        $this->assertNull($this->teamRepository->getDefaultTeamForUser($user));
    }

    public function testIsUserOwnerOfTeamReturnsTrue(): void
    {
        $user = User::factory()
            ->withOwnTeam()
            ->create();
        $team = $user->teams()->first();
        $this->assertTrue($this->teamRepository->isUserOwnerOfTeam($user, $team));
    }

    public function testIsUserOwnerOfTeamReturnsFalse(): void
    {
        $user = User::factory()
            ->create();
        $team = Team::factory()->create();
        $this->assertFalse($this->teamRepository->isUserOwnerOfTeam($user, $team));
    }

    public function testCreateOwnTeamReturnsCorrectTeam(): void
    {
        $user = User::withoutEvents(static function () {
            return User::factory()
                ->create();
        });
        $newTeam = $this->teamRepository->createOwnTeamForUser($user);
        $this->assertTrue($newTeam->exists);
        $team = $user->teams()->latest()->first();

        $this->assertSame($team->getKey(), $newTeam->getKey());
    }

    public function testIsMemberOfTeamReturnsTrue(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->create();

        $team->users()->attach($user->id);

        $result = $this->teamRepository->isMemberOfTeam($user, $team);

        $this->assertTrue($result, 'User should be recognized as a team member');
    }

    public function testIsMemberOfTeamReturnsFalse(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->create();


        $result = $this->teamRepository->isMemberOfTeam($user, $team);

        $this->assertFalse($result, 'User should NOT be recognized as a team member');
    }

    public function testGetTeamByUniqueSlugReturnsMatchingTeam(): void
    {
        $team = Team::factory()->create([
            'slug' => 'unique-slug-123',
        ]);

        $found = $this->teamRepository->getTeamByUniqueSlug('unique-slug-123');

        $this->assertNotNull($found, 'Team should be found by slug');
        $this->assertSame($team->id, $found->id);
    }

    public function testGetTeamByUniqueSlugReturnsNullWhenNotFound(): void
    {
        Team::factory()->create([
            'slug' => 'existing-slug',
        ]);

        $found = $this->teamRepository->getTeamByUniqueSlug('nonexistent-slug');
        $this->assertNull($found, 'Should return null when no team with given slug exists');
    }

}
