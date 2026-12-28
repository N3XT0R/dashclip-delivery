<?php

declare(strict_types=1);

namespace App\Exceptions\Video;

use App\Enum\Video\UploadFailureEnum;

/**
 * Thrown when a resumable upload cannot be opened, continued or finished.
 */
final class UploadRefusedException extends VideoException
{
    public function __construct(public readonly UploadFailureEnum $reason)
    {
        parent::__construct($reason->value);
    }
}
