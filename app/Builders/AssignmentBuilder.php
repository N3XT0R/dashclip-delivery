<?php

declare(strict_types=1);

namespace App\Builders;

use App\Enum\StatusEnum;
use App\Models\Assignment;
use App\Models\Download;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Query vocabulary of offers: which offers a query selects and how it sorts them.
 *
 * @extends Builder<Assignment>
 */
final class AssignmentBuilder extends Builder
{
    /**
     * Offers whose video has clips of the given user.
     *
     * @param User $user The uploader of the clips.
     *
     * @return $this
     */
    public function hasUsersClips(User $user): static
    {
        return $this->whereHas('video', function (Builder $video) use ($user): void {
            $video->whereHas('clips', function (Builder $clips) use ($user): void {
                $clips->where('user_id', $user->getKey());
            });
        });
    }

    /**
     * Offers of the given channels.
     *
     * @param array<int, int> $channelIds Ids of the channels.
     *
     * @return $this
     */
    public function hasChannelIds(array $channelIds): static
    {
        return $this->whereIn('channel_id', $channelIds);
    }

    /**
     * Offers whose video shows at least one of the given event categories.
     *
     * @param array<int, int|string> $categoryIds Ids of the categories.
     *
     * @return $this
     */
    public function hasCategories(array $categoryIds): static
    {
        return $this->whereHas(
            'videoWithTrashed.clipsWithTrashed.categories',
            static fn (Builder $categories): Builder => $categories->whereIn('event_categories.id', $categoryIds),
        );
    }

    /**
     * Offers a channel can still download: queued or notified, not expired, and their video still exists.
     *
     * @return $this
     */
    public function available(): static
    {
        return $this
            ->whereHas('video')
            ->whereIn('status', [
                StatusEnum::QUEUED->value,
                StatusEnum::NOTIFIED->value,
            ])
            ->where(function (Builder $query): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Offers on their channel's watchlist that can still be taken. Expired or returned offers stay
     * out, even while they keep their mark.
     *
     * @return $this
     */
    public function onWatchlist(): static
    {
        return $this->whereHas('watchlistEntry')->available();
    }

    /**
     * Picked up offers with at least one download, the most recently downloaded first.
     *
     * @return $this
     */
    public function downloaded(): static
    {
        return $this
            ->where('status', StatusEnum::PICKEDUP->value)
            ->whereHas('downloads')
            ->orderByLatestDownload();
    }

    /**
     * Sorts offers by their most recent download without duplicating rows per download.
     *
     * @param string $direction Sort direction, asc or desc.
     *
     * @return $this
     */
    public function orderByLatestDownload(string $direction = 'desc'): static
    {
        return $this->orderBy(
            Download::query()
                ->select('downloaded_at')
                ->whereColumn('downloads.assignment_id', 'assignments.id')
                ->latest('downloaded_at')
                ->limit(1),
            $direction
        );
    }

    /**
     * Expired offers, the most recently changed first.
     *
     * @return $this
     */
    public function expired(): static
    {
        return $this
            ->where('status', StatusEnum::EXPIRED->value)
            ->latest('updated_at');
    }

    /**
     * Returned offers, the most recently changed first.
     *
     * @return $this
     */
    public function returned(): static
    {
        return $this
            ->where('status', StatusEnum::REJECTED->value)
            ->latest('updated_at');
    }
}
