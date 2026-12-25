<?php

declare(strict_types=1);

namespace App\Services\Team;

use App\Models\Team;
use App\Models\User;

/**
 * Decides which submitter name channels see for an upload: the team's shared name when the team
 * uses one, otherwise the member's own submitter name or account name.
 */
class SubmitterNameService
{
    /**
     * @param User $user the member who uploads
     * @param Team|null $team the team the upload belongs to
     * @return string
     */
    public function forUpload(User $user, ?Team $team): string
    {
        return $team?->sharedSubmitterName() ?? (string) $user->display_name;
    }
}
