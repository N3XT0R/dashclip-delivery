<?php

declare(strict_types=1);

namespace App\Services\Team;

use App\Exceptions\Team\TeamDeletionNotAllowedException;
use App\Exceptions\Team\TeamInvitationInvalidException;
use App\Exceptions\Team\TeamMembershipNotAllowedException;
use App\Mail\TeamInvitationMail;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamInvitationRepository;
use App\Repository\TeamRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Invitations, joining, leaving and removing members of a team, and deleting a team. Only the
 * owner manages a team; members can leave on their own.
 */
readonly class TeamMembershipService
{
    public function __construct(
        private TeamRepository $teams,
        private TeamInvitationRepository $invitations,
    ) {
    }

    /**
     * Invites an e-mail address and sends the link.
     *
     * @param Team $team the team
     * @param User $owner who invites; must own the team
     * @param string $email address of the invited person
     * @return TeamInvitation
     * @throws TeamMembershipNotAllowedException when the inviter does not own the team, the team
     *         is the personal one or the address already belongs to a member
     */
    public function invite(Team $team, User $owner, string $email): TeamInvitation
    {
        $this->assertOwner($team, $owner);

        // others are invited into a team created for sharing, the personal team stays private
        if ($team->is_personal) {
            throw new TeamMembershipNotAllowedException('teams.errors.personal_team_invite');
        }
        $email = Str::lower(trim($email));

        if ($team->users()->whereRaw('LOWER(users.email) = ?', [$email])->exists()) {
            throw new TeamMembershipNotAllowedException('teams.errors.already_member');
        }

        $plainToken = bin2hex(random_bytes(32));
        $invitation = $this->invitations->replaceOpen($team, $email, hash('sha256', $plainToken), $owner);
        Mail::to($email)->send(new TeamInvitationMail($invitation, $plainToken));

        activity('teams')->causedBy($owner)->performedOn($team)
            ->withProperties(['invitation_id' => $invitation->getKey()])
            ->log('Team member invited');

        return $invitation;
    }

    /**
     * Joins the team of the invitation; the user must be signed in with the invited address.
     *
     * @param string $plainToken token from the invitation link
     * @param User $user the signed-in user
     * @return Team the joined team
     * @throws TeamInvitationInvalidException when the link is unknown, used, expired or meant for
     *         another address
     */
    public function accept(string $plainToken, User $user): Team
    {
        $invitation = $this->invitations->findByTokenHash(hash('sha256', $plainToken));
        if ($invitation === null || !$invitation->isOpen()) {
            throw new TeamInvitationInvalidException('teams.errors.invitation_invalid');
        }

        if (Str::lower($user->email) !== $invitation->email) {
            throw new TeamInvitationInvalidException('teams.errors.invitation_other_account');
        }

        $team = $invitation->team;
        DB::transaction(function () use ($team, $user, $invitation): void {
            $team->users()->syncWithoutDetaching([$user->getKey()]);
            $this->invitations->markAccepted($invitation);
        });

        activity('teams')->causedBy($user)->performedOn($team)->log('Team invitation accepted');

        return $team;
    }

    /**
     * @param Team $team the team
     * @param User $owner who removes; must own the team
     * @param User $member the member to remove; never the owner
     * @return void
     * @throws TeamMembershipNotAllowedException
     */
    public function remove(Team $team, User $owner, User $member): void
    {
        $this->assertOwner($team, $owner);
        if ($this->teams->isUserOwnerOfTeam($member, $team)) {
            throw new TeamMembershipNotAllowedException('teams.errors.owner_stays');
        }

        $team->users()->detach($member->getKey());
        activity('teams')->causedBy($owner)->performedOn($team)
            ->withProperties(['user_id' => $member->getKey()])
            ->log('Team member removed');
    }

    /**
     * @param Team $team the team to leave
     * @param User $member the leaving member; the owner cannot leave
     * @return void
     * @throws TeamMembershipNotAllowedException
     */
    public function leave(Team $team, User $member): void
    {
        if ($this->teams->isUserOwnerOfTeam($member, $team)) {
            throw new TeamMembershipNotAllowedException('teams.errors.owner_stays');
        }

        $team->users()->detach($member->getKey());
        activity('teams')->causedBy($member)->performedOn($team)->log('Team left');
    }

    /**
     * Makes another member the owner; the former owner stays as a member.
     *
     * @param Team $team the shared team
     * @param User $owner who hands over; must own the team
     * @param User $member the future owner; must already be a member
     * @return void
     * @throws TeamMembershipNotAllowedException
     */
    public function transferOwnership(Team $team, User $owner, User $member): void
    {
        $this->assertOwner($team, $owner);
        if ($team->is_personal || !$this->teams->isMemberOfTeam($member, $team)) {
            throw new TeamMembershipNotAllowedException('teams.errors.transfer_to_member');
        }

        $team->update(['owner_id' => $member->getKey()]);
        activity('teams')->causedBy($owner)->performedOn($team)
            ->withProperties(['user_id' => $member->getKey()])
            ->log('Team handed over');
    }

    /**
     * Deletes a team that holds no videos. The owner's personal team stays.
     *
     * @param Team $team the team
     * @param User $owner who deletes; must own the team
     * @return void
     * @throws TeamDeletionNotAllowedException when the team is the personal team or has videos
     * @throws TeamMembershipNotAllowedException when the user does not own the team
     */
    public function delete(Team $team, User $owner): void
    {
        $this->assertOwner($team, $owner);

        if ($team->is_personal) {
            throw new TeamDeletionNotAllowedException('teams.errors.personal_team');
        }

        // videos follow their team when it is deleted, so a team with videos must stay
        if (Video::withTrashed()->where('team_id', $team->getKey())->exists()) {
            throw new TeamDeletionNotAllowedException('teams.errors.has_videos');
        }

        activity('teams')->causedBy($owner)->withProperties(['team_id' => $team->getKey()])->log('Team deleted');
        $team->delete();
    }

    /**
     * @throws TeamMembershipNotAllowedException
     */
    private function assertOwner(Team $team, User $user): void
    {
        if (!$this->teams->isUserOwnerOfTeam($user, $team)) {
            throw new TeamMembershipNotAllowedException('teams.errors.owner_only');
        }
    }
}
