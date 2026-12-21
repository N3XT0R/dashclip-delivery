<?php

declare(strict_types=1);

namespace App\Services\Blog;

use App\Repository\PostRepository;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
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
        $linksByLocale = [];
        foreach ($event->getDocument()->iterator() as $node) {
            if (!$node instanceof Link || ($target = $this->articleTarget($node->getUrl())) === null) {
                continue;
            }

            [$locale, $slug] = $target;
            $linksByLocale[$locale][$slug][] = $node;
        }

        foreach ($linksByLocale as $locale => $linksBySlug) {
            $published = $this->posts->publishedForLocale($locale)->toBase()
                ->whereIn('slug', array_keys($linksBySlug))->pluck('slug')->flip();

            foreach ($linksBySlug as $slug => $links) {
                if ($published->has($slug)) {
                    continue;
                }

                foreach ($links as $link) {
                    foreach ($link->children() as $child) {
                        $link->insertBefore($child);
                    }
                    $link->detach();
                }
            }
        }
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
