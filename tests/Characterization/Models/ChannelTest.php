<?php

declare(strict_types=1);

namespace Tests\Characterization\Models;

use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Repository\VideoRepository;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\DatabaseTestCase;

/** Secures channel filtering and downloaded recipients before moving queries into ChannelBuilder. */
final class ChannelTest extends DatabaseTestCase
{
    public function testActiveFilterExcludesPausedChannels(): void
    {
        $active = Channel::factory()->create();
        $paused = Channel::factory()->paused()->create();

        $channels = Channel::query()->whereKey([$active->getKey(), $paused->getKey()])->isActive()->get();

        $this->assertSame([$active->getKey()], $channels->modelKeys());
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testAccessFilterUsesMembershipEvenBeforeVerification(bool $verified): void
    {
        $member = User::factory()->standard()->create();
        $outsider = User::factory()->standard()->create();
        $own = Channel::factory()->create();
        $foreign = Channel::factory()->create();
        $empty = Channel::factory()->create();
        $own->channelUsers()->attach($member, ['is_user_verified' => $verified]);
        $foreign->channelUsers()->attach($outsider, ['is_user_verified' => true]);

        $channels = Channel::query()->whereKey([$own->getKey(), $foreign->getKey(), $empty->getKey()])
            ->userHasAccess($member)->get();

        $this->assertSame([$own->getKey()], $channels->modelKeys());
    }

    public function testDownloadedRecipientsMatchTheVideoOnceAndLoadOnlyVerifiedUsers(): void
    {
        $video = Video::factory()->create();
        $otherVideo = Video::factory()->create();
        $recipient = Channel::factory()->paused()->create();
        $foreign = Channel::factory()->create();
        $waiting = Channel::factory()->create();
        Channel::factory()->create();
        $verified = User::factory()->standard()->count(2)->create();
        $unverified = User::factory()->standard()->create();
        foreach ($verified as $user) {
            $recipient->channelUsers()->attach($user, ['is_user_verified' => true]);
        }
        $recipient->channelUsers()->attach($unverified, ['is_user_verified' => false]);
        $offer = Assignment::factory()->forChannel($recipient)->forVideo($video)->create();
        Download::factory()->forAssignment($offer)->count(2)->create();
        $otherOffer = Assignment::factory()->forChannel($foreign)->forVideo($otherVideo)->create();
        Download::factory()->forAssignment($otherOffer)->create();
        Assignment::factory()->forChannel($waiting)->forVideo($video)->create();

        $channels = $this->app->make(VideoRepository::class)->channelsThatDownloaded($video);

        $this->assertSame([$recipient->getKey()], $channels->modelKeys());
        $this->assertTrue($channels->first()->relationLoaded('channelUsers'));
        $this->assertSame(
            $verified->modelKeys(),
            $channels->first()->channelUsers->sortBy('id')->modelKeys(),
        );
    }

    public function testVideoWithoutDownloadsHasNoRecipients(): void
    {
        $video = Video::factory()->create();
        Assignment::factory()->forVideo($video)->create();

        $channels = $this->app->make(VideoRepository::class)->channelsThatDownloaded($video);

        $this->assertSame([], $channels->modelKeys());
    }
}
