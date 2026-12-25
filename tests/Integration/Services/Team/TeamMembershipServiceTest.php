<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Team;

use App\Exceptions\Team\TeamDeletionNotAllowedException;
use App\Exceptions\Team\TeamException;
use App\Exceptions\Team\TeamInvitationInvalidException;
use App\Exceptions\Team\TeamMembershipNotAllowedException;
use App\Mail\TeamInvitationMail;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamInvitationRepository;
use App\Repository\TeamRepository;
use App\Services\Team\TeamMembershipService;
use Closure;
use Illuminate\Support\Facades\Mail;
use Tests\DatabaseTestCase;

final class TeamMembershipServiceTest extends DatabaseTestCase
{
    private User $owner;

    private Team $team;

    private TeamMembershipService $memberships;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->owner = User::factory()->withOwnTeam()->create();
        $this->team = $this->app->make(TeamRepository::class)->createTeamForOwner($this->owner, 'Familie Müller');
        $this->memberships = $this->app->make(TeamMembershipService::class);
    }

    public function testOwnerInvitesAnAddressAndTheLinkIsMailed(): void
    {
        $invitation = $this->memberships->invite($this->team, $this->owner, '  Mama@Example.com ');

        $this->assertSame('mama@example.com', $invitation->email);
        $this->assertTrue($invitation->isOpen());
        $this->assertTrue($invitation->inviter->is($this->owner));
        $this->assertTrue($this->team->invitations->contains($invitation));
        Mail::assertQueued(TeamInvitationMail::class, function (TeamInvitationMail $mail) use ($invitation): bool {
            return $mail->hasTo('mama@example.com')
                && $mail->invitation->is($invitation)
                && hash('sha256', $mail->plainToken) === $invitation->token_hash;
        });
    }

    public function testInvitingAgainReplacesTheOpenInvitation(): void
    {
        $first = $this->memberships->invite($this->team, $this->owner, 'mama@example.com');
        $second = $this->memberships->invite($this->team, $this->owner, 'mama@example.com');

        $this->assertModelMissing($first);
        $this->assertSame([$second->getKey()], $this->app->make(TeamInvitationRepository::class)->openForTeam($this->team)->modelKeys());
    }

    public function testOnlyTheOwnerInvitesAndMembersAreNotInvitedTwice(): void
    {
        $member = User::factory()->create(['email' => 'mama@example.com']);
        $this->team->users()->attach($member);

        $this->assertRefused('teams.errors.owner_only', fn () => $this->memberships->invite($this->team, $member, 'other@example.com'));
        $this->assertRefused('teams.errors.already_member', fn () => $this->memberships->invite($this->team, $this->owner, 'MAMA@example.com'));
        Mail::assertNothingQueued();
    }

    public function testNobodyIsInvitedIntoThePersonalTeam(): void
    {
        $personal = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->owner);

        $this->assertRefused('teams.errors.personal_team_invite', fn () => $this->memberships->invite($personal, $this->owner, 'mama@example.com'));
        Mail::assertNothingQueued();
    }

    public function testInvitedPersonJoinsWithTheInvitedAddress(): void
    {
        $mama = User::factory()->create(['email' => 'Mama@Example.com']);
        $invitation = TeamInvitation::factory()->for($this->team)->withToken('plain')->create(['email' => 'mama@example.com']);

        $joined = $this->memberships->accept('plain', $mama);

        $this->assertTrue($joined->is($this->team));
        $this->assertTrue($this->team->users()->whereKey($mama->getKey())->exists());
        $this->assertNotNull($invitation->refresh()->accepted_at);
        $this->assertRefused('teams.errors.invitation_invalid', fn () => $this->memberships->accept('plain', $mama));
    }

    public function testInvitationForAnotherAddressExpiredOrUnknownIsRefused(): void
    {
        $someone = User::factory()->create(['email' => 'someone@example.com']);
        TeamInvitation::factory()->for($this->team)->withToken('for-mama')->create(['email' => 'mama@example.com']);
        TeamInvitation::factory()->for($this->team)->withToken('expired')->expired()->create(['email' => 'someone@example.com']);

        $this->assertRefused('teams.errors.invitation_other_account', fn () => $this->memberships->accept('for-mama', $someone));
        $this->assertRefused('teams.errors.invitation_invalid', fn () => $this->memberships->accept('expired', $someone));
        $this->assertRefused('teams.errors.invitation_invalid', fn () => $this->memberships->accept('unknown', $someone));
        $this->assertFalse($this->team->users()->whereKey($someone->getKey())->exists());
    }

    public function testOwnerRemovesMembersButNeverThemselves(): void
    {
        $member = User::factory()->create();
        $this->team->users()->attach($member);

        $this->assertRefused('teams.errors.owner_only', fn () => $this->memberships->remove($this->team, $member, $this->owner));
        $this->assertRefused('teams.errors.owner_stays', fn () => $this->memberships->remove($this->team, $this->owner, $this->owner));

        $this->memberships->remove($this->team, $this->owner, $member);

        $this->assertFalse($this->team->users()->whereKey($member->getKey())->exists());
    }

    public function testMembersLeaveButTheOwnerStays(): void
    {
        $member = User::factory()->create();
        $this->team->users()->attach($member);

        $this->memberships->leave($this->team, $member);

        $this->assertFalse($this->team->users()->whereKey($member->getKey())->exists());
        $this->assertRefused('teams.errors.owner_stays', fn () => $this->memberships->leave($this->team, $this->owner));
    }

    public function testOnlyAnEmptyTeamThatIsNotThePersonalOneCanBeDeleted(): void
    {
        $personal = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->owner);
        $withVideo = $this->app->make(TeamRepository::class)->createTeamForOwner($this->owner, 'With video');
        Video::factory()->create(['team_id' => $withVideo->getKey()])->delete();
        $member = User::factory()->create();

        $this->assertRefused('teams.errors.personal_team', fn () => $this->memberships->delete($personal, $this->owner));
        $this->assertModelExists($personal);
        $this->assertRefused('teams.errors.has_videos', fn () => $this->memberships->delete($withVideo, $this->owner));
        $this->assertRefused('teams.errors.owner_only', fn () => $this->memberships->delete($this->team, $member));

        $this->memberships->delete($this->team, $this->owner);

        $this->assertModelMissing($this->team);
        $this->assertModelExists($withVideo);
    }

    public function testOpenInvitationsCanBeRevokedAndExpiredOnesAreNotListed(): void
    {
        $open = TeamInvitation::factory()->for($this->team)->create();
        TeamInvitation::factory()->for($this->team)->expired()->create();
        TeamInvitation::factory()->for($this->team)->create(['accepted_at' => now()]);
        $repository = $this->app->make(TeamInvitationRepository::class);

        $this->assertSame([$open->getKey()], $repository->openForTeam($this->team)->modelKeys());

        $repository->revoke($this->team, $open->getKey());

        $this->assertSame([], $repository->openForTeam($this->team)->modelKeys());
    }

    public function testSharedNameIsOnlyUsedWhenSetAndSwitchedOn(): void
    {
        $this->team->forceFill(['display_name' => 'Familie Müller'])->save();
        $this->assertSame('Familie Müller', $this->team->refresh()->sharedSubmitterName());
        $this->assertTrue($this->team->use_shared_name);

        $this->team->forceFill(['use_shared_name' => false])->save();
        $this->assertNull($this->team->refresh()->sharedSubmitterName());
    }

    private function assertRefused(string $translationKey, Closure $change): void
    {
        try {
            $change();
            $this->fail('The change must be refused with '.$translationKey);
        } catch (TeamException $exception) {
            $this->assertSame($translationKey, $exception->translationKey);
            $this->assertContains($exception::class, [
                TeamMembershipNotAllowedException::class,
                TeamInvitationInvalidException::class,
                TeamDeletionNotAllowedException::class,
            ]);
        }
    }
}
