<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Repository\ChannelRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PublicFooter extends Component
{
    /**
     * Resolve the repository supplying publicly listed channel names and the configured footer links.
     */
    public function __construct(
        private readonly ChannelRepository $channelRepository,
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * Render the shared footer with the current channel visibility choices.
     */
    public function render(): View
    {
        return view('components.public.footer', [
            'channels' => $this->channelRepository->getHomepageChannels(),
            'helpCenterUrl' => $this->helpCenterUrl(),
        ]);
    }

    /**
     * Address of the external help center, or null when none is configured.
     */
    private function helpCenterUrl(): ?string
    {
        $url = $this->config->get('app.help_center_url');

        return filled($url) ? (string) $url : null;
    }
}
