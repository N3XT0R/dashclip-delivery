<?php

declare(strict_types=1);

namespace App\Application\Assignment;

use App\Exceptions\Offer\InvalidOfferTeamNoteException;
use App\Exceptions\Offer\OfferTeamAccessDeniedException;
use App\Models\Assignment;
use App\Models\OfferTeamNote;
use App\Models\User;
use App\Repository\ChannelRepository;
use App\Repository\OfferTeamNoteRepository;

/**
 * Adds an internal comment and/or rating of an offer for the channel team. Neither status nor
 * deadline of the offer change.
 */
readonly class AddOfferTeamNote
{
    public function __construct(
        private OfferTeamNoteRepository $notes,
        private ChannelRepository $channels,
    ) {
    }

    /**
     * @param Assignment $assignment the offer
     * @param User $author who writes the note
     * @param string|null $body the comment
     * @param int|null $rating rating from 1 to 5
     * @return OfferTeamNote
     * @throws OfferTeamAccessDeniedException when the author has no access to the offer's channel
     * @throws InvalidOfferTeamNoteException when the note is empty, too long or rated out of range
     */
    public function handle(Assignment $assignment, User $author, ?string $body, ?int $rating): OfferTeamNote
    {
        if (!$this->channels->getChannelsForUser($author)->contains('id', $assignment->channel_id)) {
            throw new OfferTeamAccessDeniedException('No access to the channel of this offer.');
        }

        $body = trim((string) $body);
        $body = $body === '' ? null : $body;

        if ($body === null && $rating === null) {
            throw new InvalidOfferTeamNoteException('body', 'offer_team_notes.validation.empty');
        }

        if ($body !== null && mb_strlen($body) > OfferTeamNote::MAX_BODY_LENGTH) {
            throw new InvalidOfferTeamNoteException('body', 'offer_team_notes.validation.too_long');
        }

        if ($rating !== null && ($rating < OfferTeamNote::MIN_RATING || $rating > OfferTeamNote::MAX_RATING)) {
            throw new InvalidOfferTeamNoteException('rating', 'offer_team_notes.validation.rating');
        }

        return $this->notes->add($assignment, $author, $body, $rating);
    }
}
