<?php

declare(strict_types=1);

namespace App\DTO\Help;

/**
 * One result of the help search.
 */
final readonly class HelpSearchHitDto
{
    /**
     * @param string $title section or article
     * @param string $source page or area the hit belongs to
     */
    public function __construct(
        public string $title,
        public string $source,
        public string $excerpt,
        public string $url,
    ) {
    }
}
