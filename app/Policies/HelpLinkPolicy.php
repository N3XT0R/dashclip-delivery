<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HelpLink;
use App\Models\User;

class HelpLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HelpLink');
    }

    public function view(User $user, HelpLink $helpLink): bool
    {
        return $user->can('View:HelpLink');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HelpLink');
    }

    public function update(User $user, HelpLink $helpLink): bool
    {
        return $user->can('Update:HelpLink');
    }

    public function delete(User $user, HelpLink $helpLink): bool
    {
        return $user->can('Delete:HelpLink');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HelpLink');
    }
}
