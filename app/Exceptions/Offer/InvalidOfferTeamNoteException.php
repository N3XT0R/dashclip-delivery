<?php

declare(strict_types=1);

namespace App\Exceptions\Offer;

/**
 * A team note without content, with a rating out of range or with a too long text.
 */
final class InvalidOfferTeamNoteException extends OfferException
{
    /**
     * @param string $field form field the problem belongs to: body or rating
     * @param string $translationKey message for the person entering the note
     */
    public function __construct(public readonly string $field, public readonly string $translationKey)
    {
        parent::__construct($translationKey);
    }
}
