<?php

declare(strict_types=1);

namespace App\Events\Channel;

use App\Events\AbstractQueuedAfterCommitEvent;
use App\Models\Channel;

class ChannelVideoReceptionPaused extends AbstractQueuedAfterCommitEvent
{
    public function __construct(
        public readonly Channel $channel,
    ) {
    }
}
