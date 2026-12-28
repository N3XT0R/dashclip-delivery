<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use App\Notifications\OffersExpiringNotification;
use Illuminate\Support\Facades\Notification;
use Tests\DatabaseTestCase;

final class RemindExpiringOffersCommandTest extends DatabaseTestCase
{
    public function testReportsHowManyChannelsWereReminded(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        Notification::fake();
        $channel = Channel::factory()->create();
        $operator = User::factory()->haveAccessToChannel($channel)->create();
        Assignment::factory()->forChannel($channel)->create(['expires_at' => now()->addHours(5)]);

        $this->artisan('notify:expiring-offers')
            ->expectsOutputToContain('Channels reminded: 1')
            ->assertSuccessful();

        Notification::assertSentTo($operator, OffersExpiringNotification::class);
    }
}
