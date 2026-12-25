<?php

declare(strict_types=1);

namespace Tests\Integration\Notifications;

use App\Enum\Guard\GuardEnum;
use App\Models\Channel;
use App\Models\User;
use App\Notifications\OfferDownloadReadyNotification;
use App\Repository\UserMailConfigRepository;
use Filament\Actions\Exports\Models\Export;
use Tests\DatabaseTestCase;

final class OfferDownloadReadyNotificationTest extends DatabaseTestCase
{
    public function testIsSentByMailOnlyAndKeepsExportAndChannel(): void
    {
        $user = User::factory()->create();
        $channel = Channel::factory()->create();
        $export = new Export();
        $export->setAttribute('id', 42);
        $notification = new OfferDownloadReadyNotification($export, GuardEnum::STANDARD->value, $channel);

        self::assertSame(['mail'], $notification->via($user));
        self::assertSame(['export' => 42, 'channel' => $channel->getKey()], $notification->toArray($user));

        app(UserMailConfigRepository::class)->setChannelForUser($user, OfferDownloadReadyNotification::class, 'mail', false);
        self::assertSame([], $notification->via($user));
    }
}
