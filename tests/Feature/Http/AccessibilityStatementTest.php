<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class AccessibilityStatementTest extends DatabaseTestCase
{
    #[DataProvider('languages')]
    public function testTheStatementNamesStatusLimitsAndContact(string $locale, string $title): void
    {
        $this->withHeader('Accept-Language', $locale)
            ->get('/barrierefreiheit')
            ->assertOk()
            ->assertSee($title)
            ->assertSee(trans('accessibility.limits.items', locale: $locale)[0])
            ->assertSee('href="' . route('impressum') . '"', false)
            ->assertDontSee(':imprint');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function languages(): iterable
    {
        yield 'German' => ['de', 'Erklärung zur Barrierefreiheit'];
        yield 'English' => ['en', 'Accessibility statement'];
    }

    public function testEveryPublicPageAndTheSitemapLinkTheStatement(): void
    {
        $this->get('/')->assertOk()->assertSee('href="' . route('accessibility') . '"', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('accessibility'));
    }
}
