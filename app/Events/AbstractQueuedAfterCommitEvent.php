<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event whose listeners run on the queue, dispatched only once the surrounding transaction committed.
 */
abstract class AbstractQueuedAfterCommitEvent implements ShouldQueue, ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;
}
