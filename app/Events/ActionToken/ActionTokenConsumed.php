<?php

declare(strict_types=1);

namespace App\Events\ActionToken;

use App\Events\AbstractQueuedAfterCommitEvent;
use App\Models\ActionToken;

class ActionTokenConsumed extends AbstractQueuedAfterCommitEvent
{
    public function __construct(
        public readonly ActionToken $token
    ) {
    }
}
