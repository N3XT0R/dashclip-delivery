<?php

declare(strict_types=1);

namespace Tests\Integration\Notifications;

use App\Models\Channel;
use App\Models\User;
use App\Notifications\OffersExpiringNotification;
use Tests\DatabaseTestCase;

final class OffersExpiringNotificationTest extends DatabaseTestCase
{
    private const string URL = 'https://example.test/offers';

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('en');
    }

    public function testThePortalNoticeHighlightsTheWatchlist(): void
    {
        $data = new OffersExpiringNotification('Roads', 3, 48, ['<b>deer</b>.mp4'], self::URL)
            ->toDatabase(User::factory()->create());

        self::assertSame('filament', $data['format']);
        self::assertStringContainsString('3 offers for "Roads" end within the next 48 hours.', $data['body']);
        self::assertStringContainsString('&lt;b&gt;deer&lt;/b&gt;.mp4', $data['body']);
        self::assertSame(self::URL, $data['actions'][0]['url']);
    }

    public function testWithoutWatchlistAndLinkOnlyTheCountRemains(): void
    {
        $data = new OffersExpiringNotification('Roads', 1, 24, [], null)->toDatabase(User::factory()->create());

        self::assertSame('One offer for "Roads" ends within the next 24 hours.', $data['body']);
        self::assertSame([], $data['actions']);
    }

    public function testTheMailCarriesCountWatchlistAndLink(): void
    {
        $user = User::factory()->create();
        $mail = new OffersExpiringNotification('Roads', 2, 48, ['deer.mp4'], self::URL)->toMail($user);

        $mail->assertTo($user->email);
        $mail->assertHasSubject('2 offers end soon');
        $mail->assertSeeInHtml('deer.mp4');
        $mail->assertSeeInHtml(self::URL);
    }

    public function testOnlyChannelOperatorsSeeThePreference(): void
    {
        $operator = User::factory()->haveAccessToChannel(Channel::factory()->create())->create();

        self::assertTrue(OffersExpiringNotification::isVisibleFor($operator));
        self::assertFalse(OffersExpiringNotification::isVisibleFor(User::factory()->create()));
    }
}
