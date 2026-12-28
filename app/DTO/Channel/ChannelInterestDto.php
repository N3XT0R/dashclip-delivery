<?php

declare(strict_types=1);

namespace App\DTO\Channel;

use App\DTO\Video\VideoClipFactsDto;

/**
 * Which clips a channel prefers and which it does not want to be offered.
 */
final readonly class ChannelInterestDto
{
    /**
     * @param list<int> $preferredCategoryIds
     * @param list<int> $excludedCategoryIds
     * @param int|null $minSeconds shortest wanted clip, null for any length
     * @param int|null $maxSeconds longest wanted clip, null for any length
     */
    public function __construct(
        public array $preferredCategoryIds = [],
        public array $excludedCategoryIds = [],
        public ?int $minSeconds = null,
        public ?int $maxSeconds = null,
    ) {
    }

    /**
     * Whether at least one video of a group has a preferred category.
     *
     * @param iterable<VideoClipFactsDto> $group
     */
    public function prefers(iterable $group): bool
    {
        foreach ($group as $facts) {
            if (array_intersect($facts->categoryIds, $this->preferredCategoryIds) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a group must not be offered, which one unwanted video is enough for.
     *
     * @param iterable<VideoClipFactsDto> $group
     */
    public function rejects(iterable $group): bool
    {
        foreach ($group as $facts) {
            if (
                array_intersect($facts->categoryIds, $this->excludedCategoryIds) !== []
                || !$this->hasFittingLength($facts->lengths)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * One clip of a wanted length is enough. A video whose clips have no times is not held back.
     *
     * @param list<int> $lengths
     */
    private function hasFittingLength(array $lengths): bool
    {
        return $lengths === [] || array_any(
            $lengths,
            fn (int $seconds): bool => $seconds >= ($this->minSeconds ?? 0)
                && $seconds <= ($this->maxSeconds ?? PHP_INT_MAX),
        );
    }
}
