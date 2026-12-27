<?php

declare(strict_types=1);

namespace App\View\Components\Public;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Shared header of the public website with its main links, search, sign-in and registration.
 */
final class Navigation extends Component
{
    /**
     * Resolve the configuration that holds the optional help center address.
     */
    public function __construct(private readonly ConfigRepository $config)
    {
    }

    /**
     * Render the header with every link prepared for the current locale.
     */
    public function render(): View
    {
        return view('components.public.navigation', [
            'homeUrl' => url('/'),
            'links' => $this->links(),
            'blogSearchUrl' => route($this->isEnglish() ? 'blog.en.search' : 'blog.search'),
            'loginUrl' => route('filament.standard.auth.login'),
            'registerUrl' => route('filament.standard.auth.register'),
        ]);
    }

    /**
     * Main navigation links in display order, ending with the help center when one is configured.
     *
     * @return array<string, string> link labels mapped to their addresses
     */
    private function links(): array
    {
        $home = url('/');
        $links = [
            __('public.home') => $home,
            __('public.process') => $home.'#ablauf',
            __('public.channels') => $home.'#kanaele',
            __('public.offers') => $home.'#angebote',
            __('public.help') => $home.'#hilfe',
            'Blog' => route($this->isEnglish() ? 'blog.en.index' : 'blog.index'),
        ];

        $helpCenterUrl = $this->config->get('app.help_center_url');
        if (filled($helpCenterUrl)) {
            $links[__('public.help_center')] = (string) $helpCenterUrl;
        }

        return $links;
    }

    /**
     * Whether the page is shown in English, which uses its own blog addresses.
     */
    private function isEnglish(): bool
    {
        return app()->getLocale() === 'en';
    }
}
