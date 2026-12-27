<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Public;

use App\Constants\Config\PublicWebsiteConfigEntry;
use App\Services\Contracts\ConfigServiceInterface;
use App\View\Components\Public\Navigation;
use Mockery;
use Tests\TestCase;

final class NavigationTest extends TestCase
{
    public function testRenderOmitsTheHelpCenterWhenNoneIsConfigured(): void
    {
        $this->app->setLocale('de');

        $view = $this->navigation('')->render();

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
        $this->app->setLocale('en');

        $links = $this->navigation('https://help.example.test')->render()->getData()['links'];

        self::assertSame(['Blog', 'Help center'], array_slice(array_keys($links), -2));
        self::assertSame(route('blog.en.index'), $links['Blog']);
        self::assertSame('https://help.example.test', $links['Help center']);
    }

    private function navigation(string $helpCenterUrl): Navigation
    {
        $settings = Mockery::mock(ConfigServiceInterface::class);
        $settings->shouldReceive('get')
            ->once()
            ->with(PublicWebsiteConfigEntry::HELP_CENTER_URL, 'default', '')
            ->andReturn($helpCenterUrl);

        return new Navigation($settings);
    }
}
