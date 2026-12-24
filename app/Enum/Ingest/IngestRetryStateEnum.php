<?php

declare(strict_types=1);

namespace App\Enum\Ingest;

/**
 * Whether the automatic requeue may start a video's processing again.
 */
enum IngestRetryStateEnum: string
{
    /** The current step has attempts left. */
    case RETRYABLE = 'retryable';

    /** The current step used all automatic attempts. */
    case EXHAUSTED = 'exhausted';

    /** The current step failed in a way another attempt cannot fix. */
    case PERMANENT = 'permanent';
}
