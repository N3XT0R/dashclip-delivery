<?php

declare(strict_types=1);

namespace App\Enum\Video;

/**
 * Whether a submitter may offer a finished video again, and if not, why.
 */
enum VideoResubmissionStateEnum: string
{
    case ALLOWED = 'allowed';
    case NOT_PERMITTED = 'not_permitted';
    case STILL_IN_DISTRIBUTION = 'still_in_distribution';
    case ALREADY_RESUBMITTED = 'already_resubmitted';
    case NEVER_DISTRIBUTED = 'never_distributed';
    case FILES_REMOVED = 'files_removed';
    case WAITING_PERIOD = 'waiting_period';
    case NO_CHANNEL_LEFT = 'no_channel_left';

    public function isAllowed(): bool
    {
        return $this === self::ALLOWED;
    }
}
