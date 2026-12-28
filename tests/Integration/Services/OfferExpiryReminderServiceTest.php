<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Constants\Config\DefaultConfigEntry;
use App\Enum\StatusEnum;
use App\Facades\Cfg;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\OfferWatchlistEntry;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Notifications\OffersExpiringNotification;
use App\Services\OfferExpiryReminderService;
use Illuminate\Support\Facades\Notification;
use Tests\DatabaseTestCase;

final class OfferExpiryReminderServiceTest extends DatabaseTestCase
{
    private Channel $channel;
    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 10:00:00');
        Notification::fake();
        $this->channel = Channel::factory()->paused()->create(['name' => 'Straßenkanal']);
        $this->operator = User::factory()->withOwnTeam()->haveAccessToChannel($this->channel)->create();
    }

    public function testCountsOnlyOpenOffersEndingSoonAndNamesTheWatchlist(): void
    {
        $marked = $this->offer('merken.mp4', 20);
        OfferWatchlistEntry::factory()->create(['assignment_id' => $marked->getKey()]);
        $this->offer('bald.mp4', 47);
        $this->offer('spaeter.mp4', 49);
        $this->offer('geladen.mp4', 20, StatusEnum::PICKEDUP);

        self::assertSame(1, $this->remind());

        Notification::assertSentTo(
            $this->operator,
            function (OffersExpiringNotification $notification): bool {
                self::assertSame('Straßenkanal', $notification->channelName);
                self::assertSame(2, $notification->count);
                self::assertSame(48, $notification->hours);
                self::assertSame(['merken.mp4'], $notification->watchlist);
                self::assertStringContainsString('expiring_soon', (string) $notification->url);

                return true;
            },
        );
    }

    public function testAChannelIsRemindedAtMostOncePerDay(): void
    {
        $this->offer('bald.mp4', 47);

        self::assertSame(1, $this->remind());
        self::assertSame(0, $this->remind());

        $this->travel(1)->days();
        self::assertSame(1, $this->remind());
        Notification::assertSentToTimes($this->operator, OffersExpiringNotification::class, 2);
    }

    public function testUnverifiedUsersAreNotReminded(): void
    {
        $this->channel->channelUsers()->updateExistingPivot($this->operator->getKey(), ['is_user_verified' => false]);
        $this->offer('bald.mp4', 20);

        self::assertSame(0, $this->remind());
        Notification::assertNothingSent();
    }

    public function testAnOperatorWithoutTeamGetsTheReminderWithoutLink(): void
    {
        $operator = User::factory()->haveAccessToChannel($this->channel)->create();
        Team::query()->where('owner_id', $operator->getKey())->delete();
        $this->offer('bald.mp4', 20);

        $this->remind();

        Notification::assertSentTo(
            $operator,
            static fn (OffersExpiringNotification $notification): bool => $notification->url === null,
        );
    }

    public function testZeroHoursSwitchTheReminderOff(): void
    {
        Cfg::set(DefaultConfigEntry::OFFER_REMINDER_HOURS, 0, 'default', 'int');
        $this->offer('bald.mp4', 20);

        self::assertSame(0, $this->remind());
        Notification::assertNothingSent();
    }

    private function remind(): int
    {
        return $this->app->make(OfferExpiryReminderService::class)->remind();
    }

    private function offer(string $name, int $hoursLeft, StatusEnum $status = StatusEnum::NOTIFIED): Assignment
    {
        return Assignment::factory()
            ->forVideo(Video::factory()->create(['original_name' => $name]))
            ->forChannel($this->channel)
            ->create(['expires_at' => now()->addHours($hoursLeft), 'status' => $status->value]);
    }
}
