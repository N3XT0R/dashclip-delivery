<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Public;

use App\View\Components\Public\Navigation;
use Tests\TestCase;

final class NavigationTest extends TestCase
{
    public function testRenderOmitsTheHelpCenterWhenNoneIsConfigured(): void
    {
        config(['app.help_center_url' => '']);
        $this->app->setLocale('de');

        $view = $this->app->make(Navigation::class)->render();

        self::assertSame('components.public.navigation', $view->name());
        self::assertSame([
            __('public.home') => url('/'),
            __('public.process') => url('/').'#ablauf',
            __('public.channels') => url('/').'#kanaele',
            __('public.offers') => url('/').'#angebote',
            __('public.help') => url('/').'#hilfe',
            'Blog' => route('blog.index'),
        ], $view->getData()['links']);
        self::assertSame(route('blog.search'), $view->getData()['blogSearchUrl']);
        self::assertSame(route('filament.standard.auth.login'), $view->getData()['loginUrl']);
        self::assertSame(route('filament.standard.auth.register'), $view->getData()['registerUrl']);
        self::assertSame(url('/'), $view->getData()['homeUrl']);
    }

    public function testRenderAddsTheConfiguredHelpCenterAfterTheBlog(): void
    {
        config(['app.help_center_url' => 'https://help.example.test']);
        $this->app->setLocale('en');

        $links = $this->app->make(Navigation::class)->render()->getData()['links'];

        self::assertSame(['Blog', 'Help center'], array_slice(array_keys($links), -2));
        self::assertSame(route('blog.en.index'), $links['Blog']);
        self::assertSame('https://help.example.test', $links['Help center']);
    }
}
