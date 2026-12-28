<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EventCategory;
use App\Models\User;

class EventCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:EventCategory');
    }

    public function view(User $user, EventCategory $eventCategory): bool
    {
        return $user->can('View:EventCategory');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:EventCategory');
    }

    public function update(User $user, EventCategory $eventCategory): bool
    {
        return $user->can('Update:EventCategory');
    }

    public function delete(User $user, EventCategory $eventCategory): bool
    {
        return $user->can('Delete:EventCategory');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:EventCategory');
    }
}
