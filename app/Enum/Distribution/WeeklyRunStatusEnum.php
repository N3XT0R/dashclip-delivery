<?php

declare(strict_types=1);

namespace App\Enum\Distribution;

/**
 * Outcome of a weekly distribution run as named in its report.
 */
enum WeeklyRunStatusEnum: string
{
    /** Every step ran and new offers were made. */
    case SUCCESS = 'success';

    /** Every step ran, but nothing was offered. */
    case EMPTY = 'empty';

    /** The distribution failed for some uploaders, the others received offers. */
    case PARTIAL = 'partial';

    /** The run stopped at a step. */
    case FAILED = 'failed';
}
