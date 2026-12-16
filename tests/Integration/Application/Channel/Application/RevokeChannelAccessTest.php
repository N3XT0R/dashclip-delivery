<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Channel\Application;

use App\Application\Channel\Application\RevokeChannelAccess;
use App\Enum\Guard\GuardEnum;
use App\Enum\Users\RoleEnum;
use App\Models\Channel;
use App\Models\User;
use App\Repository\ChannelRepository;
use App\Repository\RoleRepository;
use Tests\DatabaseTestCase;

final class RevokeChannelAccessTest extends DatabaseTestCase
{
    public function testHandleRevokesChannelAccessAndTheOperatorRoleOfTheLastChannel(): void
    {
        $user = User::factory()->create();
        $channel = Channel::factory()->create();
        $channelRepository = $this->app->make(ChannelRepository::class);
        $roleRepository = $this->app->make(RoleRepository::class);
        $channelRepository->assignUserToChannel($user, $channel, true);
        $roleRepository->giveRoleToUser($user, RoleEnum::CHANNEL_OPERATOR, GuardEnum::STANDARD);

        $this->app->make(RevokeChannelAccess::class)->handle($user, $channel);

        $this->assertFalse($channelRepository->hasUserAccessToChannel($user, $channel));
        $this->assertFalse($roleRepository->hasRole($user, RoleEnum::CHANNEL_OPERATOR, GuardEnum::STANDARD));
    }
}
