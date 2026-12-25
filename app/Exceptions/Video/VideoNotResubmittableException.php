<?php

declare(strict_types=1);

namespace App\Exceptions\Video;

use App\DTO\Video\VideoResubmissionCheckDto;

/**
 * Thrown when a resubmission is confirmed although a rule prevents it, e.g. after the state changed.
 */
final class VideoNotResubmittableException extends VideoException
{
    public function __construct(public readonly VideoResubmissionCheckDto $check)
    {
        parent::__construct($check->message());
    }
}
