<?php

declare(strict_types=1);

namespace App\Repository;

use App\DTO\Help\HelpSectionDto;
use App\Enum\Help\HelpPageEnum;
use App\Models\HelpLink;
use App\Models\HelpSection;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HelpRepository
{
    /**
     * Links of a page. A hint the user hid is left out as long as it is new; afterwards the link is
     * ordinary help again.
     *
     * @return Collection<int, HelpLink>
     */
    public function linksFor(HelpPageEnum $page, User $user): Collection
    {
        return HelpLink::query()
            ->whereJsonContains('pages', $page->value)
            ->where(static fn (Builder $link) => $link
                ->whereNull('new_until')
                ->orWhere('new_until', '<=', now())
                ->orWhereDoesntHave('dismissedBy', static fn (Builder $by) => $by->whereKey($user->getKey())))
            ->orderByDesc('new_until')
            ->orderBy('id')
            ->get();
    }

    public function dismiss(int $helpLinkId, User $user): void
    {
        HelpLink::query()->find($helpLinkId)?->dismissedBy()->syncWithoutDetaching([$user->getKey()]);
    }

    /**
     * Replace the copy of the help site.
     *
     * @param list<HelpSectionDto> $sections
     */
    public function replaceSections(array $sections): void
    {
        DB::transaction(static function () use ($sections): void {
            HelpSection::query()->delete();
            foreach ($sections as $section) {
                HelpSection::query()->create((array) $section);
            }
        });
    }

    /**
     * Sections that contain every word, hits in a heading first.
     *
     * @param list<string> $words
     * @return Collection<int, HelpSection>
     */
    public function searchSections(string $locale, array $words, int $limit): Collection
    {
        $patterns = array_map(
            static fn (string $word): string => '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%',
            $words,
        );
        $query = HelpSection::query()->where('locale', $locale);
        foreach ($patterns as $pattern) {
            $query->where(static fn (Builder $section) => $section
                ->whereRaw("heading LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("page_title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("content LIKE ? ESCAPE '!'", [$pattern]));
        }

        return $query
            ->orderByRaw("CASE WHEN heading LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$patterns[0] ?? '%'])
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }
}
