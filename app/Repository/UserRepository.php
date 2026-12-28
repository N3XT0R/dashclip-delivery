<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\Guard\GuardEnum;
use App\Enum\Users\RoleEnum;
use App\Models\Clip;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
    /**
     * Get a user by their display name.
     * @param string $displayName
     * @return User|null
     */
    public function getUserByDisplayName(string $displayName): ?User
    {
        return User::query()
            ->where('users.submitted_name', $displayName)
            ->orWhere('users.name', $displayName)
            ->first();
    }

    /** Whether the user uploaded at least one clip, deleted ones included. */
    public function hasSubmittedClips(User $user): bool
    {
        return Clip::withTrashed()->where('user_id', $user->getKey())->exists();
    }

    /**
     * Get all users.
     * @return Collection<User>
     */
    public function getAllUsers(): Collection
    {
        return User::all();
    }

    /**
     * Get all users who are not assigned to any team.
     * @return Collection<User>
     */
    public function getAllUsersWithoutTeam(): Collection
    {
        return User::doesntHave('teams')->get();
    }

    /**
     * Get the currently authenticated user.
     * @return User|null
     */
    public function getCurrentUser(): ?User
    {
        return auth()->user();
    }

    /**
     * Find a user by its id.
     * @param int $id
     * @return User|null
     */
    public function findById(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function getUserByEmail(string $email): ?User
    {
        return User::query()
            ->where('email', $email)
            ->first();
    }

    /**
     * Users eligible for the inactivity reminder: their last login (or account creation when no
     * login is recorded) and any recorded panel activity are at least $days ago,
     * no reminder was sent in the last $days, they hold a role
     * on the standard-panel guard, and excludes anyone holding the SUPER_ADMIN role, on any guard.
     *
     * @return Collection<User>
     */
    public function getUsersEligibleForInactivityReminder(int $days = 7): Collection
    {
        $threshold = now()->subDays($days);

        return User::query()
            ->where(function (Builder $query) use ($threshold) {
                $query->whereNull('last_activity_at')
                    ->orWhere('last_activity_at', '<=', $threshold);
            })
            ->where(function (Builder $query) use ($threshold) {
                $query->where('last_login_at', '<=', $threshold)
                    ->orWhere(function (Builder $query) use ($threshold) {
                        $query->whereNull('last_login_at')
                            ->where('created_at', '<=', $threshold);
                    });
            })
            ->where(function (Builder $query) use ($threshold) {
                $query->whereNull('last_login_reminder_sent_at')
                    ->orWhere('last_login_reminder_sent_at', '<=', $threshold);
            })
            ->whereHas('roles', fn (Builder $query) => $query->where('guard_name', GuardEnum::STANDARD->value))
            ->whereDoesntHave('roles', fn (Builder $query) => $query->where('name', RoleEnum::SUPER_ADMIN->value))
            ->get();
    }

}
