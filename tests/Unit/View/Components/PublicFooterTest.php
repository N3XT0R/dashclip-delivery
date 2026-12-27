<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components;

use App\Repository\ChannelRepository;
use App\View\Components\PublicFooter;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

final class PublicFooterTest extends TestCase
{
    public function testRenderPassesChannelsAndTheConfiguredHelpCenter(): void
    {
        config(['app.help_center_url' => 'https://help.example.test']);

        $view = $this->footer()->render();

        self::assertSame('components.public.footer', $view->name());
        self::assertTrue($view->getData()['channels']->isEmpty());
        self::assertSame('https://help.example.test', $view->getData()['helpCenterUrl']);
    }

    public function testRenderPassesNoHelpCenterWhenNoneIsConfigured(): void
    {
        config(['app.help_center_url' => null]);

        self::assertNull($this->footer()->render()->getData()['helpCenterUrl']);
    }

    private function footer(): PublicFooter
    {
        $channels = Mockery::mock(ChannelRepository::class);
        $channels->shouldReceive('getHomepageChannels')->once()->andReturn(new Collection());

        return new PublicFooter($channels, $this->app->make('config'));
    }
}
