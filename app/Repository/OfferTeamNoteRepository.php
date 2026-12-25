<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\Activity;
use App\Models\Assignment;
use App\Models\OfferTeamNote;
use App\Models\User;
use Illuminate\Support\Collection;

class OfferTeamNoteRepository
{
    public const string WATCHLIST_ADDED = 'Offer added to the channel watchlist';
    public const string WATCHLIST_REMOVED = 'Offer removed from the channel watchlist';

    /**
     * @param Assignment $assignment the offer
     * @param User $author who writes the note
     * @param string|null $body comment, already trimmed
     * @param int|null $rating rating from 1 to 5
     * @return OfferTeamNote
     */
    public function add(Assignment $assignment, User $author, ?string $body, ?int $rating): OfferTeamNote
    {
        return OfferTeamNote::query()->create([
            'assignment_id' => $assignment->getKey(),
            'channel_id' => $assignment->channel_id,
            'user_id' => $author->getKey(),
            'body' => $body,
            'rating' => $rating,
        ]);
    }

    /**
     * Notes of an offer, newest first, with their authors.
     *
     * @param Assignment $assignment the offer
     * @return Collection<int, OfferTeamNote>
     */
    public function forAssignment(Assignment $assignment): Collection
    {
        return OfferTeamNote::query()
            ->where('assignment_id', $assignment->getKey())
            ->with('user:id,name,submitted_name')
            ->latest('id')
            ->get();
    }

    /**
     * Who put the offer on the channel watchlist or took it off, newest first.
     *
     * @param Assignment $assignment the offer
     * @return Collection<int, Activity>
     */
    public function watchlistHistory(Assignment $assignment): Collection
    {
        return Activity::query()
            ->where('log_name', 'assignments')
            ->where('subject_type', $assignment->getMorphClass())
            ->where('subject_id', $assignment->getKey())
            ->whereIn('description', [self::WATCHLIST_ADDED, self::WATCHLIST_REMOVED])
            ->with('causer')
            ->latest('id')
            ->get();
    }
}
