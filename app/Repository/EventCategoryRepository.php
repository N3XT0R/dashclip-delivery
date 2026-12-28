<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\EventCategory;
use Illuminate\Database\Eloquent\Collection;

class EventCategoryRepository
{
    /**
     * Categories that can be chosen, in the order set by the administrators.
     *
     * @return Collection<int, EventCategory>
     */
    public function active(): Collection
    {
        return EventCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Names of the categories that can be chosen, in the current language.
     *
     * @return array<int, string> name by id
     */
    public function options(): array
    {
        return $this->active()->pluck('name', 'id')->all();
    }

    /**
     * @param list<string> $slugs
     * @return list<int>
     */
    public function idsForSlugs(array $slugs): array
    {
        return EventCategory::query()->whereIn('slug', $slugs)->pluck('id')->all();
    }
}
