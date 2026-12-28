<?php

declare(strict_types=1);

namespace App\DTO\EventCategory;

/**
 * Categories recognised in a text, for example the categories column of an info CSV.
 */
final readonly class ResolvedCategoriesDto
{
    /**
     * @param list<int> $ids recognised categories
     * @param array<string, string|null> $unknown similar category by the value nobody knows
     */
    public function __construct(
        public array $ids = [],
        public array $unknown = [],
    ) {
    }
}
