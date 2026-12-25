<?php

declare(strict_types=1);

namespace App\Exceptions\Offer;

/**
 * The user has no access to the channel the offer belongs to.
 */
final class OfferTeamAccessDeniedException extends OfferException
{
}
