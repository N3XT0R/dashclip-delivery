<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\Announcement\AudienceEnum;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AnnouncementRepository
{
    /**
     * Running notices for the given audiences that the user did not hide, warnings first.
     *
     * @param list<AudienceEnum> $audiences
     * @return Collection<int, Announcement>
     */
    public function visibleFor(User $user, array $audiences): Collection
    {
        return Announcement::query()
            ->whereIn('audience', $audiences)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->whereDoesntHave(
                'dismissedBy',
                static fn (Builder $users): Builder => $users->whereKey($user->getKey()),
            )
            ->orderByDesc('level')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();
    }

    /** Hide the notice for the user; an unknown notice is ignored. */
    public function dismiss(int $announcementId, User $user): void
    {
        Announcement::query()->find($announcementId)?->dismissedBy()->syncWithoutDetaching([$user->getKey()]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Announcement
    {
        return Announcement::query()->create($attributes);
    }
}
