<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Constants\Config\PublicWebsiteConfigEntry;
use App\Repository\ChannelRepository;
use App\Services\Contracts\ConfigServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PublicFooter extends Component
{
    /**
     * Resolve the repository supplying publicly listed channel names and the configured footer links.
     */
    public function __construct(
        private readonly ChannelRepository $channelRepository,
        private readonly ConfigServiceInterface $settings,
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
        $url = $this->settings->get(PublicWebsiteConfigEntry::HELP_CENTER_URL, 'default', '');

        return filled($url) ? (string) $url : null;
    }
}
