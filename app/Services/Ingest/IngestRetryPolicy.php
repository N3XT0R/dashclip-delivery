<?php

declare(strict_types=1);

namespace App\Services\Ingest;

use App\Enum\Ingest\IngestRetryStateEnum;
use App\Enum\Ingest\IngestStepEnum;
use App\Enum\ProcessingStatusEnum;
use App\Exceptions\IO\FileNotFoundException;
use App\Models\Video;
use Carbon\CarbonInterface;

/**
 * Limits the automatic requeue of a video's processing. The attempts of the current step are kept in
 * the video, so the limit holds across scheduler runs and for every requeue command. A failed step
 * waits longer after each attempt: one hour, then two, four and eight.
 */
final readonly class IngestRetryPolicy
{
    /** Automatic attempts per processing step. */
    public const int MAX_ATTEMPTS = 5;

    /** Wait after the first failed attempt; it doubles with each further attempt. */
    public const int BASE_DELAY_MINUTES = 60;

    /** @var list<class-string> failures that another attempt cannot fix */
    private const array PERMANENT_FAILURES = [FileNotFoundException::class];

    public function __construct(private IngestStateService $ingestState)
    {
    }

    public function stateOf(Video $video): IngestRetryStateEnum
    {
        $step = $this->currentStep($video);
        if ($step === null) {
            return IngestRetryStateEnum::RETRYABLE;
        }

        if ($this->failedPermanently($video, $step)) {
            return IngestRetryStateEnum::PERMANENT;
        }

        return $this->ingestState->getStepAttempts($video, $step) >= self::MAX_ATTEMPTS
            ? IngestRetryStateEnum::EXHAUSTED
            : IngestRetryStateEnum::RETRYABLE;
    }

    /**
     * Whether an automatic requeue may start the video again now. A failed video also has to wait
     * for the delay of its attempt count.
     *
     * @param Video $video a video of the requeue commands
     * @param CarbonInterface $now
     * @return bool
     */
    public function mayRequeue(Video $video, CarbonInterface $now): bool
    {
        if ($this->stateOf($video) !== IngestRetryStateEnum::RETRYABLE) {
            return false;
        }

        if ($video->processing_status !== ProcessingStatusEnum::Failed) {
            return true;
        }

        return $video->updated_at === null
            || $video->updated_at->lessThanOrEqualTo($now->copy()->subMinutes($this->delayMinutes($video)));
    }

    /** Minutes a failed video waits before its next automatic attempt. */
    public function delayMinutes(Video $video): int
    {
        $step = $this->currentStep($video);
        $attempts = $step === null ? 0 : $this->ingestState->getStepAttempts($video, $step);

        return self::BASE_DELAY_MINUTES * 2 ** max(0, $attempts - 1);
    }

    private function currentStep(Video $video): ?IngestStepEnum
    {
        return IngestStepEnum::tryFrom($this->ingestState->getCurrentStep($video) ?? '');
    }

    private function failedPermanently(Video $video, IngestStepEnum $step): bool
    {
        $type = data_get($video->meta, "ingest.steps.{$step->value}.error.type");
        if (!is_string($type)) {
            return false;
        }

        foreach (self::PERMANENT_FAILURES as $permanent) {
            if (is_a($type, $permanent, true)) {
                return true;
            }
        }

        return false;
    }
}
