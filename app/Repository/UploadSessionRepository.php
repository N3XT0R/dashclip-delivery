<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\UploadSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UploadSessionRepository
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function create(User $user, array $attributes): UploadSession
    {
        return UploadSession::query()->create(['user_id' => $user->getKey(), ...$attributes]);
    }

    public function findForUser(User $user, string $uuid): ?UploadSession
    {
        return $this->current($user)->where('uuid', $uuid)->first();
    }

    /**
     * Find the session of an earlier attempt to send the same file.
     *
     * A finished session whose video is gone does not count, so the file can be sent again.
     */
    public function findSameFile(User $user, string $hash, int $totalBytes): ?UploadSession
    {
        return $this->current($user)
            ->where('hash', $hash)
            ->where('total_bytes', $totalBytes)
            ->where(static fn (Builder $query): Builder => $query
                ->whereColumn('received_bytes', '<', 'total_bytes')
                ->orWhereHas('video'))
            ->latest('id')
            ->first();
    }

    public function countOpen(User $user): int
    {
        return $this->current($user)->whereColumn('received_bytes', '<', 'total_bytes')->count();
    }

    /**
     * @return Collection<int, UploadSession>
     */
    public function expired(): Collection
    {
        return UploadSession::query()->where('expires_at', '<=', now())->get();
    }

    /**
     * @return Builder<UploadSession>
     */
    private function current(User $user): Builder
    {
        return UploadSession::query()->where('user_id', $user->getKey())->where('expires_at', '>', now());
    }
}
