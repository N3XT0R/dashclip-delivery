<?php

declare(strict_types=1);

namespace App\Application\Assignment;

use App\Models\Assignment;
use App\Models\User;
use App\Repository\OfferTeamNoteRepository;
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

        // the watchlist is shared by the channel team, so changes stay traceable
        activity('assignments')
            ->causedBy($user)
            ->performedOn($assignment)
            ->withProperties(['assignment_id' => $assignment->getKey(), 'channel_id' => $assignment->channel_id])
            ->log($isOnWatchlist ? OfferTeamNoteRepository::WATCHLIST_REMOVED : OfferTeamNoteRepository::WATCHLIST_ADDED);

        $assignment->unsetRelation('watchlistEntry');

        return !$isOnWatchlist;
    }
}
