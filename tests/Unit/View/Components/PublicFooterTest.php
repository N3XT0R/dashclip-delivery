<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components;

use App\Constants\Config\PublicWebsiteConfigEntry;
use App\Repository\ChannelRepository;
use App\Services\Contracts\ConfigServiceInterface;
use App\View\Components\PublicFooter;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

final class PublicFooterTest extends TestCase
{
    public function testRenderPassesChannelsAndTheConfiguredHelpCenter(): void
    {
        $view = $this->footer('https://help.example.test')->render();

        self::assertSame('components.public.footer', $view->name());
        self::assertTrue($view->getData()['channels']->isEmpty());
        self::assertSame('https://help.example.test', $view->getData()['helpCenterUrl']);
    }

    public function testRenderPassesNoHelpCenterWhenNoneIsConfigured(): void
    {
        self::assertNull($this->footer('')->render()->getData()['helpCenterUrl']);
    }

    private function footer(string $helpCenterUrl): PublicFooter
    {
        $channels = Mockery::mock(ChannelRepository::class);
        $channels->shouldReceive('getHomepageChannels')->once()->andReturn(new Collection());
        $settings = Mockery::mock(ConfigServiceInterface::class);
        $settings->shouldReceive('get')
            ->once()
            ->with(PublicWebsiteConfigEntry::HELP_CENTER_URL, 'default', '')
            ->andReturn($helpCenterUrl);

        return new PublicFooter($channels, $settings);
    }
}
