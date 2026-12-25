<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Collection;

class TeamInvitationRepository
{
    /**
     * Replaces any open invitation of the address to the team with a new one.
     *
     * @param Team $team the team
     * @param string $email normalized address of the invited person
     * @param string $tokenHash SHA-256 hash of the link token
     * @param User $inviter who invites
     * @return TeamInvitation
     */
    public function replaceOpen(Team $team, string $email, string $tokenHash, User $inviter): TeamInvitation
    {
        TeamInvitation::query()
            ->where('team_id', $team->getKey())
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->delete();

        return TeamInvitation::query()->create([
            'team_id' => $team->getKey(),
            'email' => $email,
            'token_hash' => $tokenHash,
            'invited_by' => $inviter->getKey(),
            'expires_at' => now()->addDays(TeamInvitation::VALID_DAYS),
        ]);
    }

    public function findByTokenHash(string $tokenHash): ?TeamInvitation
    {
        return TeamInvitation::query()->with('team')->where('token_hash', $tokenHash)->first();
    }

    /**
     * Invitations of the team that can still be accepted, newest first.
     *
     * @param Team $team the team
     * @return Collection<int, TeamInvitation>
     */
    public function openForTeam(Team $team): Collection
    {
        return TeamInvitation::query()
            ->where('team_id', $team->getKey())
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();
    }

    public function markAccepted(TeamInvitation $invitation): void
    {
        $invitation->forceFill(['accepted_at' => now()])->save();
    }

    public function revoke(Team $team, int $invitationId): void
    {
        TeamInvitation::query()->where('team_id', $team->getKey())->whereKey($invitationId)->whereNull('accepted_at')->delete();
    }
}
