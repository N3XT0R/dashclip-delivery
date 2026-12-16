<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Enum\ProcessingStatusEnum;

/**
 * Which videos a requeue command picks up: those that have stayed in one processing status for a given time.
 */
final readonly class StaleVideoRequeueRuleValueObject
{
    /**
     * @param ProcessingStatusEnum $status The processing status whose videos are requeued.
     * @param int $staleAfterMinutes Minutes since the last update after which a video counts as stale.
     * @param string $errorLogMessage Message logged when loading or requeuing the videos fails.
     */
    public function __construct(
        public ProcessingStatusEnum $status,
        public int $staleAfterMinutes,
        public string $errorLogMessage,
    ) {
    }
}
