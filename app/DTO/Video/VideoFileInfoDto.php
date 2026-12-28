<?php

declare(strict_types=1);

namespace App\DTO\Video;

/**
 * Technical facts of a video file.
 */
final readonly class VideoFileInfoDto
{
    /**
     * @param int $width width in pixels as shown, rotation applied
     * @param int $height height in pixels as shown, rotation applied
     * @param float|null $framesPerSecond null when the file does not tell
     * @param float|null $seconds length, null when the file does not tell
     */
    public function __construct(
        public int $width,
        public int $height,
        public ?float $framesPerSecond,
        public ?float $seconds = null,
    ) {
    }

    /** The shorter side, which names a resolution like 720p also for upright videos. */
    public function resolution(): int
    {
        return min($this->width, $this->height);
    }
}
