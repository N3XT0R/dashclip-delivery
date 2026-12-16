<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Channel\Application;

use App\Application\Channel\Application\ApproveChannelAccess;
use App\Enum\Guard\GuardEnum;
use App\Enum\Users\RoleEnum;
use App\Models\ChannelApplication;
use App\Notifications\ChannelAccessApprovedNotification;
use App\Repository\ChannelRepository;
use App\Repository\RoleRepository;
use Illuminate\Support\Facades\Notification;
use Tests\DatabaseTestCase;

final class ApproveChannelAccessTest extends DatabaseTestCase
{
    public function testHandleApprovesChannelAndSendsNotification(): void
    {
        Notification::fake();
        $channelApplication = ChannelApplication::factory()
            ->forExistingChannel()
            ->create();
        $user = $channelApplication->user;
        $channelRepository = $this->app->make(ChannelRepository::class);
        $channelRepository->assignUserToChannel($user, $channelApplication->channel);

        $this->app->make(ApproveChannelAccess::class)->handle($channelApplication);

        $this->assertTrue($channelRepository->isUserVerifiedForChannel($user, $channelApplication->channel));
        $this->assertTrue(
            $this->app->make(RoleRepository::class)->hasRole($user, RoleEnum::CHANNEL_OPERATOR, GuardEnum::STANDARD)
        );
        Notification::assertSentTo($user, ChannelAccessApprovedNotification::class);
    }
}
