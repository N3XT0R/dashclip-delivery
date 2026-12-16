<?php

declare(strict_types=1);

namespace App\Builders;

use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** @extends Builder<Channel> */
final class ChannelBuilder extends Builder
{
    public function isActive(): self
    {
        return $this->where('is_video_reception_paused', false);
    }

    public function userHasAccess(User $user): self
    {
        return $this->whereHas('channelUsers', static function (Builder $query) use ($user): void {
            $query->where('user_id', $user->getKey());
        });
    }

    public function downloadedVideo(Video $video): self
    {
        return $this->whereHas('assignments', static function (Builder $query) use ($video): void {
            $query->where('video_id', $video->getKey())->whereHas('downloads');
        });
    }

    public function withVerifiedUsers(): self
    {
        return $this->with([
            'channelUsers' => static fn (BelongsToMany $relation) => $relation->wherePivot('is_user_verified', true),
        ]);
    }
}
