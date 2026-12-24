<?php

declare(strict_types=1);

namespace App\Services\Blog;

use App\Repository\PostRepository;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExtensionInterface;

final readonly class PublicArticleLinksExtension implements ExtensionInterface
{
    /** Use the public blog origin and the same visibility scope as the article route. */
    public function __construct(private PostRepository $posts, private string $blogOrigin)
    {
    }

    /** Apply visibility to parsed links before the regular safe HTML renderer runs. */
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, $this->hideUnavailableLinks(...));
    }

    /** Keep the label and its inline formatting when a link target is not public. */
    private function hideUnavailableLinks(DocumentParsedEvent $event): void
    {
        foreach ($this->articleLinksByLocale($event->getDocument()) as $locale => $linksBySlug) {
            $unpublishedSlugs = array_diff_key($linksBySlug, $this->publishedSlugs($locale, array_keys($linksBySlug)));
            foreach (array_merge(...array_values($unpublishedSlugs)) as $link) {
                $this->unwrap($link);
            }
        }
    }

    /**
     * Group the links that point to public article paths by locale and slug.
     * @return array<string, array<string, list<Link>>>
     */
    private function articleLinksByLocale(Document $document): array
    {
        $linksByLocale = [];
        foreach ($document->iterator() as $node) {
            $target = $node instanceof Link ? $this->articleTarget($node->getUrl()) : null;
            if ($target !== null) {
                [$locale, $slug] = $target;
                $linksByLocale[$locale][$slug][] = $node;
            }
        }

        return $linksByLocale;
    }

    /**
     * Look up which of the given slugs are public in one batch per locale.
     * @param list<array-key> $slugs Numeric slugs arrive as integer array keys.
     * @return array<string, int> Published slugs as keys.
     */
    private function publishedSlugs(string $locale, array $slugs): array
    {
        return $this->posts->publishedForLocale($locale)->toBase()
            ->whereIn('slug', $slugs)->pluck('slug')->flip()->all();
    }

    /** Replace a link with its children, so the label and its inline formatting stay. */
    private function unwrap(Link $link): void
    {
        foreach ($link->children() as $child) {
            $link->insertBefore($child);
        }
        $link->detach();
    }

    /**
     * Match only localized public article paths; leave search, taxonomy and external URLs alone.
     * @return array{string, string}|null
     */
    private function articleTarget(string $url): ?array
    {
        $parts = parse_url($url);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        if (isset($parts['scheme']) || isset($parts['host'])) {
            $origin = parse_url($this->blogOrigin);
            $scheme = strtolower($parts['scheme'] ?? $origin['scheme'] ?? '');
            $originScheme = strtolower($origin['scheme'] ?? '');
            $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
            $originPort = $origin['port'] ?? ($originScheme === 'https' ? 443 : 80);
            if ($scheme !== $originScheme || $port !== $originPort
                || strcasecmp($parts['host'] ?? '', $origin['host'] ?? '') !== 0) {
                return null;
            }
        }

        if (preg_match('~^/(en/)?blog/([a-z0-9]+(?:-[a-z0-9]+)*)/?$~D', $parts['path'] ?? '', $matches) !== 1
            || $matches[2] === 'search') {
            return null;
        }

        return [$matches[1] === 'en/' ? 'en' : 'de', $matches[2]];
    }
}
