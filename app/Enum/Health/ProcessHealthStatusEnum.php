<?php

declare(strict_types=1);

namespace App\Enum\Health;

/**
 * State of a scheduled process in the system health view.
 */
enum ProcessHealthStatusEnum: string
{
    /** The last due run succeeded, or the next one is not late yet. */
    case OK = 'ok';

    /** The most recent run failed after the last success. */
    case FAILED = 'failed';

    /** A due run left no success behind. */
    case OVERDUE = 'overdue';

    /** No run was recorded yet, so nothing can be said. */
    case UNKNOWN = 'unknown';

    /** Badge color of the state. */
    public function color(): string
    {
        return match ($this) {
            self::OK => 'success',
            self::FAILED => 'danger',
            self::OVERDUE => 'warning',
            self::UNKNOWN => 'gray',
        };
    }

    public function needsAttention(): bool
    {
        return $this === self::FAILED || $this === self::OVERDUE;
    }
}
