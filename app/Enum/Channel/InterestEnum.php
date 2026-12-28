<?php

declare(strict_types=1);

namespace App\Enum\Channel;

/**
 * What a channel thinks of an event category.
 */
enum InterestEnum: string
{
    case PREFERRED = 'preferred';
    case EXCLUDED = 'excluded';
}
