<?php

declare(strict_types=1);

namespace App\DTO\Video;

use App\Enum\Video\VideoResubmissionStateEnum;
use Carbon\CarbonInterface;

/**
 * Result of checking a resubmission, with what the submitter needs to understand it.
 */
final readonly class VideoResubmissionCheckDto
{
    /**
     * @param VideoResubmissionStateEnum $state allowed, or the first rule that prevents it
     * @param CarbonInterface|null $allowedFrom end of the waiting period, when it applies
     * @param int $openChannels channels a new run could still offer the video to
     */
    public function __construct(
        public VideoResubmissionStateEnum $state,
        public ?CarbonInterface $allowedFrom = null,
        public int $openChannels = 0,
    ) {
    }

    public function message(): string
    {
        return __('video_resubmission.states.' . $this->state->value, [
            'date' => $this->allowedFrom?->format('d.m.Y'),
            'count' => $this->openChannels,
        ]);
    }
}
