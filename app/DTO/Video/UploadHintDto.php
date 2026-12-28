<?php

declare(strict_types=1);

namespace App\DTO\Video;

/**
 * A friendly hint how the submitter can improve the chances of an upload.
 */
final readonly class UploadHintDto
{
    public function __construct(
        public string $text,
        public ?string $guideUrl,
    ) {
    }
}
