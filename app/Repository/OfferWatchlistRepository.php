<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Assignment;
use App\Models\OfferWatchlistEntry;
use App\Models\User;

class OfferWatchlistRepository
{
    /**
     * Put the offer on its channel's watchlist; an offer already on it keeps its entry.
     *
     * @param Assignment $assignment the offer to remember
     * @param User|null $user who marked it
     * @return void
     */
    public function add(Assignment $assignment, ?User $user): void
    {
        OfferWatchlistEntry::query()->firstOrCreate(
            ['assignment_id' => $assignment->getKey()],
            ['user_id' => $user?->getKey()],
        );
    }

    /**
     * Take the offer off its channel's watchlist.
     *
     * @param Assignment $assignment the offer to forget
     * @return void
     */
    public function remove(Assignment $assignment): void
    {
        OfferWatchlistEntry::query()->where('assignment_id', $assignment->getKey())->delete();
    }
}
