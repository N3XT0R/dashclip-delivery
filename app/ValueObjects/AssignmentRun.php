<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\DTO\ChannelPoolDto;
use App\Models\Batch;
use Illuminate\Support\Collection;

class AssignmentRun
{
    public function __construct(
        public readonly Collection $groups,
        public readonly ChannelPoolDto $channelPool,
        public readonly VideoAssignmentContext $videoContext,
        public readonly Batch $batch,
    ) {
    }

    public function recordAssignment(int $videoId, int $channelId): void
    {
        $this->videoContext->recordAssignment($videoId, $channelId);
    }

    public function decrementQuota(int $channelId): void
    {
        $this->channelPool->quota[$channelId]--;
        $this->channelPool->offers[$channelId] = ($this->channelPool->offers[$channelId] ?? 0) + 1;
    }

    public function quotasUsedUp(): bool
    {
        return collect($this->channelPool->quota)
            ->every(fn (int $q) => $q <= 0);
    }
}
