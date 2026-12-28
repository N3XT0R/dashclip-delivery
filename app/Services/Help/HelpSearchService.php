<?php

declare(strict_types=1);

namespace App\Services\Help;

use App\DTO\Help\HelpSearchHitDto;
use App\Models\HelpSection;
use App\Models\PostTranslation;
use App\Repository\HelpRepository;
use App\Repository\PostRepository;
use Illuminate\Support\Str;

/**
 * Searches the texts of the help site and the published blog articles in one language.
 */
final readonly class HelpSearchService
{
    public const int MIN_LENGTH = 3;

    private const int HELP_LIMIT = 15;

    private const int BLOG_LIMIT = 5;

    public function __construct(private HelpRepository $help, private PostRepository $posts)
    {
    }

    /**
     * @return list<HelpSearchHitDto> help first, then blog articles
     */
    public function search(string $term, string $locale): array
    {
        $term = Str::limit(Str::squish($term), 100, '');
        if (Str::length($term) < self::MIN_LENGTH) {
            return [];
        }

        $locale = $locale === 'de' ? 'de' : 'en';
        $words = array_slice(explode(' ', $term), 0, 6);

        return [
            ...$this->help->searchSections($locale, $words, self::HELP_LIMIT)
                ->map(fn (HelpSection $section): HelpSearchHitDto => new HelpSearchHitDto(
                    $section->heading,
                    $section->page_title,
                    $this->excerpt($section->content, $words[0]),
                    $section->url,
                )),
            ...$this->posts->search($locale, $term)->limit(self::BLOG_LIMIT)->get()
                ->map(static fn (PostTranslation $post): HelpSearchHitDto => new HelpSearchHitDto(
                    $post->title,
                    __('help.search.blog'),
                    (string) $post->excerpt,
                    route($locale === 'en' ? 'blog.en.show' : 'blog.show', ['slug' => $post->slug]),
                )),
        ];
    }

    private function excerpt(string $content, string $word): string
    {
        return Str::excerpt($content, $word, ['radius' => 90]) ?? Str::limit($content, 180);
    }
}
