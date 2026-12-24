<?php

declare(strict_types=1);

namespace Tests\Integration\Notifications;

use App\Models\ChannelApplication;
use App\Models\User;
use App\Notifications\ChannelAccessApprovedNotification;
use App\Notifications\UserInactivityReminderNotification;
use App\Notifications\UserUploadDuplicatedNotification;
use App\Notifications\UserUploadProceedNotification;
use App\Repository\UserMailConfigRepository;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

final class NotificationPreferencesTest extends DatabaseTestCase
{
    public function testMailChannelIsRemovedWhenOptedOut(): void
    {
        $user = User::factory()->create();
        $repository = app(UserMailConfigRepository::class);
        $repository->setForUser($user, UserUploadDuplicatedNotification::class, false);

        $notification = new UserUploadDuplicatedNotification('example.mov');

        $channels = $notification->via($user);

        $this->assertNotContains('mail', $channels);
        $this->assertContains('database', $channels);
    }

    public function testMailChannelRespectsDefaultOptIn(): void
    {
        $user = User::factory()->create();
        $notification = new UserUploadProceedNotification('example.mov');

        $channels = $notification->via($user);

        $this->assertContains('mail', $channels);
        $this->assertContains('database', $channels);
    }

    public function testInactivityReminderMailChannelIsRemovedWhenOptedOut(): void
    {
        $user = User::factory()->create();
        $repository = app(UserMailConfigRepository::class);
        $repository->setForUser($user, UserInactivityReminderNotification::class, false);

        $notification = new UserInactivityReminderNotification(Carbon::now()->subDays(10));

        $channels = $notification->via($user);

        $this->assertNotContains('mail', $channels);
    }

    public function testInactivityReminderMailChannelRespectsDefaultOptIn(): void
    {
        $user = User::factory()->create();
        $notification = new UserInactivityReminderNotification(Carbon::now()->subDays(10));

        $channels = $notification->via($user);

        $this->assertContains('mail', $channels);
    }

    public function testTheInPortalNoticeCanBeSwitchedOffSeparately(): void
    {
        $user = User::factory()->create();
        app(UserMailConfigRepository::class)
            ->setChannelForUser($user, UserUploadProceedNotification::class, 'database', false);

        self::assertSame(['mail'], (new UserUploadProceedNotification('example.mov'))->via($user));
    }

    public function testARequiredNoticeIgnoresEveryPreference(): void
    {
        $user = User::factory()->create();
        $repository = app(UserMailConfigRepository::class);
        $repository->setChannelForUser($user, ChannelAccessApprovedNotification::class, 'mail', false);
        $repository->setChannelForUser($user, ChannelAccessApprovedNotification::class, 'database', false);
        $notification = new ChannelAccessApprovedNotification(ChannelApplication::factory()->create());

        self::assertFalse(ChannelAccessApprovedNotification::isConfigurable());
        self::assertSame(['mail', 'database'], $notification->via($user));
    }
}
