<?php

declare(strict_types=1);

namespace App\DTO\Video;

/**
 * What the clips of a video tell about it, compared with the interest profile of a channel.
 */
final readonly class VideoClipFactsDto
{
    /**
     * @param list<int> $categoryIds event categories of all clips
     * @param list<int> $lengths length in seconds of every clip that has a start and an end
     */
    public function __construct(
        public array $categoryIds = [],
        public array $lengths = [],
    ) {
    }
}
