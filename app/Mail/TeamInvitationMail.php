<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\TeamInvitation;

/**
 * Invitation to join a team, with the link that accepts it after signing in.
 */
class TeamInvitationMail extends AbstractLoggedMail
{
    public function __construct(public TeamInvitation $invitation, public string $plainToken)
    {
        $this->subjectLine = __('teams.mail.subject', ['team' => $invitation->team->name]);
    }

    protected function viewName(): string
    {
        return 'emails.team-invitation';
    }

    protected function viewData(): array
    {
        return [
            'teamName' => $this->invitation->team->name,
            'inviterName' => $this->invitation->inviter?->name,
            'acceptUrl' => route('team-invitations.accept', ['token' => $this->plainToken]),
            'expiresAt' => $this->invitation->expires_at->format('d.m.Y'),
        ];
    }
}
