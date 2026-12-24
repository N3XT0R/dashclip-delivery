<?php

declare(strict_types=1);

namespace App\Builders;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** @extends Builder<Channel> */
final class ChannelBuilder extends Builder
{
    /** Select channels outside both indefinite and scheduled reception pauses. */
    public function isActive(): static
    {
        $at = now();

        return $this->where('channels.is_video_reception_paused', false)
            ->where(static fn (Builder $query): Builder => $query
                ->whereNull('channels.reception_pause_starts_at')
                ->orWhere('channels.reception_pause_starts_at', '>', $at)
                ->orWhere('channels.reception_pause_ends_at', '<=', $at));
    }

    /** Restrict the channel workspace to the user's memberships regardless of pauses. */
    public function userHasAccess(User $user): static
    {
        return $this->whereHas('channelUsers', static fn (Builder $query): Builder => $query
            ->where('user_id', $user->getKey()));
    }
}
