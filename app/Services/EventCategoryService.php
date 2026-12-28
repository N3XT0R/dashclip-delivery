<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\EventCategory\ResolvedCategoriesDto;
use App\Models\EventCategory;
use App\Repository\EventCategoryRepository;
use Illuminate\Support\Collection;

/**
 * Recognises event categories by their German name, English name or short name.
 */
final readonly class EventCategoryService
{
    private const string SEPARATOR = ',';

    public function __construct(private EventCategoryRepository $categories)
    {
    }

    /**
     * @param string $raw one or more categories separated by commas
     * @return ResolvedCategoriesDto
     */
    public function resolve(string $raw): ResolvedCategoriesDto
    {
        $values = array_filter(array_map(trim(...), explode(self::SEPARATOR, $raw)), filled(...));
        if ($values === []) {
            return new ResolvedCategoriesDto();
        }

        $categories = $this->categories->active();
        $ids = [];
        $unknown = [];
        foreach ($values as $value) {
            $match = $categories->first(
                fn (EventCategory $category): bool => in_array(
                    mb_strtolower($value),
                    $this->spellings($category),
                    true,
                ),
            );
            if ($match === null) {
                $unknown[$value] = $this->suggestion($value, $categories);
            } else {
                $ids[] = (int) $match->getKey();
            }
        }

        return new ResolvedCategoriesDto(array_values(array_unique($ids)), $unknown);
    }

    /**
     * The category whose spelling is closest, or null when nothing is similar enough for a typo.
     *
     * @param Collection<int, EventCategory> $categories
     */
    private function suggestion(string $value, Collection $categories): ?string
    {
        $needle = mb_strtolower($value);
        $closest = null;
        $smallest = max(2, intdiv(mb_strlen($value), 3)) + 1;

        foreach ($categories as $category) {
            foreach ($this->spellings($category) as $spelling) {
                $distance = levenshtein($needle, $spelling);
                if ($distance < $smallest) {
                    $smallest = $distance;
                    $closest = $category->name;
                }
            }
        }

        return $closest;
    }

    /**
     * @return list<string>
     */
    private function spellings(EventCategory $category): array
    {
        return array_map(mb_strtolower(...), [$category->slug, $category->name_de, $category->name_en]);
    }
}
