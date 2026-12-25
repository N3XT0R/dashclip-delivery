<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Pivots\ChannelTeamPivot;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeamRepository
{
    /**
     * Create a personal team for the given user.
     * @param  User  $user
     * @return Team
     */
    public function createOwnTeamForUser(User $user): Team
    {
        $team = Team::query()->create([
            'name' => $user->name."'s Team",
            'owner_id' => $user->getKey(),
            'is_personal' => true,
        ]);

        $user->teams()->attach($team);

        return $team;
    }

    /**
     * Query the teams visible to the given user: teams they own or teams
     * they are a member of.
     * @param User $user
     * @return Builder
     */
    public function visibleForUser(User $user): Builder
    {
        return Team::query()->where(function (Builder $query) use ($user): void {
            $query->where('owner_id', $user->getKey())
                ->orWhereHas('users', static function (Builder $member) use ($user): void {
                    $member->whereKey($user->getKey());
                });
        });
    }

    /**
     * Create a team owned by the given user, generating a unique slug from
     * the team name, and attach the owner as a member.
     * @param User $owner
     * @param string $name
     * @return Team
     */
    public function createTeamForOwner(User $owner, string $name): Team
    {
        return DB::transaction(function () use ($owner, $name): Team {
            $team = Team::query()->create([
                'name' => $name,
                'slug' => Str::slug($name) . '-' . Str::lower(Str::random(6)),
                'owner_id' => $owner->getKey(),
            ]);

            $team->users()->attach($owner->getKey());

            return $team;
        });
    }

    /**
     * Get the default personal team for the given user.
     * @param  User  $user
     * @return Team|null
     */
    public function getDefaultTeamForUser(User $user): ?Team
    {
        return $user->teams()->isOwnTeam($user)->first();
    }

    /**
     * The team the user works in: the shared team they last opened, otherwise their newest shared
     * team, otherwise the personal team. Uploads land here and the panel opens it first.
     * @param User $user
     * @return Team|null
     */
    public function getWorkingTeamForUser(User $user): ?Team
    {
        $current = $user->current_team_id === null
            ? null
            : $this->sharedTeamsOf($user)->whereKey($user->current_team_id)->first();

        return $current
            ?? $this->sharedTeamsOf($user)->latest('teams.id')->first()
            ?? $this->getDefaultTeamForUser($user);
    }

    /**
     * The teams offered in the team menu: every shared team, or the personal team while there is
     * no shared one. The personal team stays reachable as fallback but is not listed beside others.
     * @param User $user
     * @return Collection<int, Team>
     */
    public function getSwitchableTeamsForUser(User $user): Collection
    {
        $shared = $this->sharedTeamsOf($user)->orderBy('teams.name')->get();

        return $shared->isNotEmpty() ? $shared : $user->teams()->get();
    }

    /**
     * Whether the user belongs to a team besides the personal one.
     * @param User $user
     * @return bool
     */
    public function hasSharedTeam(User $user): bool
    {
        return $this->sharedTeamsOf($user)->exists();
    }

    /**
     * Remember a shared team as the one the user works in. The personal team is never remembered,
     * it is the fallback anyway.
     * @param User $user
     * @param Team $team
     * @return void
     */
    public function rememberCurrentTeam(User $user, Team $team): void
    {
        if ($team->is_personal || $user->current_team_id === $team->getKey()) {
            return;
        }

        // a plain update: switching teams is no profile change worth an activity entry
        User::query()->whereKey($user->getKey())->update(['current_team_id' => $team->getKey()]);
        $user->setAttribute('current_team_id', $team->getKey());
        $user->syncOriginalAttribute('current_team_id');
    }

    /**
     * Give a new team the channel selection of the owner's personal team, so its uploads keep
     * reaching the same channels.
     * @param Team $personal
     * @param Team $team
     * @return void
     */
    public function copyChannelSelection(Team $personal, Team $team): void
    {
        $personal->channelAssignments()->get()->each(
            static fn (ChannelTeamPivot $assignment) => $team->channelAssignments()->create([
                'channel_id' => $assignment->channel_id,
                'quota' => $assignment->quota,
            ])
        );
    }

    /**
     * @param User $user
     * @return BelongsToMany<Team>
     */
    private function sharedTeamsOf(User $user): BelongsToMany
    {
        return $user->teams()->where('teams.is_personal', false);
    }

    /**
     * Check if the user can access the given team.
     * @param  User  $user
     * @param  Team  $team
     * @return bool
     */
    public function canAccessTeam(User $user, Team $team): bool
    {
        return $user->teams()->where('teams.id', $team->getKey())->exists();
    }

    /**
     * Check if the user is the owner of the given team.
     * @param  User  $user
     * @param  Team  $team
     * @return bool
     */
    public function isUserOwnerOfTeam(User $user, Team $team): bool
    {
        return $team->owner_id === $user->getKey();
    }

    /**
     * Check if the user is a member of the given team.
     * @param  User  $user
     * @param  Team  $team
     * @return bool
     */
    public function isMemberOfTeam(User $user, Team $team): bool
    {
        return $team->users()->wherePivot('user_id', $user->getKey())->exists();
    }

    /**
     * Find a team by its unique slug.
     * @param  string  $slug
     * @return Team|null
     */
    public function getTeamByUniqueSlug(string $slug): ?Team
    {
        return Team::query()
            ->where('slug', $slug)
            ->first();
    }
}
