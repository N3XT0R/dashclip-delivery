<?php

declare(strict_types=1);

namespace App\Application\Assignment;

use App\Models\Assignment;
use App\Models\User;
use App\Repository\OfferWatchlistRepository;

/**
 * Puts an offer on its channel's watchlist or takes it off again. Status and deadline of the offer
 * stay untouched.
 */
readonly class ToggleOfferWatchlist
{
    public function __construct(private OfferWatchlistRepository $watchlist)
    {
    }

    /**
     * @param Assignment $assignment the offer to mark or unmark
     * @param User|null $user who changes the mark
     * @return bool true when the offer is on the watchlist afterwards
     */
    public function handle(Assignment $assignment, ?User $user = null): bool
    {
        $isOnWatchlist = $assignment->watchlistEntry()->exists();

        if ($isOnWatchlist) {
            $this->watchlist->remove($assignment);
        } else {
            $this->watchlist->add($assignment, $user);
        }

        $assignment->unsetRelation('watchlistEntry');

        return !$isOnWatchlist;
    }
}
