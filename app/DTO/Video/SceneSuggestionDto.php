<?php

declare(strict_types=1);

namespace App\DTO\Video;

/**
 * A proposed clip range around a sudden change in the picture.
 */
final readonly class SceneSuggestionDto
{
    /**
     * @param int $start first second of the proposed clip
     * @param int $end last second of the proposed clip
     * @param float $score strength of the strongest picture change inside, between 0 and 1
     */
    public function __construct(
        public int $start,
        public int $end,
        public float $score,
    ) {
    }

    /**
     * @return array{start: int, end: int, score: float}
     */
    public function toArray(): array
    {
        return ['start' => $this->start, 'end' => $this->end, 'score' => $this->score];
    }
}
