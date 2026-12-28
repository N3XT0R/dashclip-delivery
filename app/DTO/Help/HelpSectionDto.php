<?php

declare(strict_types=1);

namespace App\DTO\Help;

/**
 * One section of a help page with the address that leads straight to it.
 */
final readonly class HelpSectionDto
{
    public function __construct(
        public string $locale,
        public string $url,
        public string $page_title,
        public string $heading,
        public string $content,
    ) {
    }
}
