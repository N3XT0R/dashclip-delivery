<?php

declare(strict_types=1);

namespace Tests\Integration\Builders;

use App\Builders\ChannelBuilder;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use Tests\DatabaseTestCase;

final class ChannelBuilderTest extends DatabaseTestCase
{
    public function testRecipientFiltersComposeWithAccessAndActiveSelection(): void
    {
        $member = User::factory()->standard()->create();
        $video = Video::factory()->create();
        $active = Channel::factory()->create();
        $paused = Channel::factory()->paused()->create();
        $foreign = Channel::factory()->create();
        foreach ([$active, $paused, $foreign] as $channel) {
            $offer = Assignment::factory()->forChannel($channel)->forVideo($video)->create();
            Download::factory()->forAssignment($offer)->create();
        }
        $active->channelUsers()->attach($member, ['is_user_verified' => false]);
        $paused->channelUsers()->attach($member, ['is_user_verified' => true]);

        $query = Channel::query()->downloadedVideo($video)->userHasAccess($member)->isActive()->withVerifiedUsers();

        $this->assertInstanceOf(ChannelBuilder::class, $query);
        $this->assertSame([$active->getKey()], $query->get()->modelKeys());
        $this->assertSame([], $query->first()->channelUsers->modelKeys());
    }

    public function testVerifiedEagerLoadingKeepsChannelsWithoutMembers(): void
    {
        $empty = Channel::factory()->create();

        $channel = Channel::query()->whereKey($empty->getKey())->withVerifiedUsers()->firstOrFail();

        $this->assertTrue($channel->relationLoaded('channelUsers'));
        $this->assertSame([], $channel->channelUsers->modelKeys());
    }
}
