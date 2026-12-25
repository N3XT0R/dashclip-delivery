<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Services\AssignmentDistributor;
use Tests\DatabaseTestCase;

/**
 * A run tells how much work it left behind: the videos it had no place for any more and the
 * uploaders it could not serve at all. Without those numbers a run that placed one video looks
 * the same as one that had nothing to do.
 */
final class DistributionBacklogTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Channel::query()->delete();
    }

    public function testVideosLeftOverWhenThePlacesRunOutAreCountedAsWaiting(): void
    {
        $this->freezeSecond();
        $this->channel('Only', 1);
        $first = $this->video();
        $second = $this->video();
        $third = $this->video();
        $this->travel(1)->hour();

        $result = app(AssignmentDistributor::class)->distribute();

        self::assertSame(1, $result['assigned']);
        self::assertSame(2, $result['waiting']);
        self::assertNull($first->refresh()->distribution_wait_reason);
        foreach ([$second, $third] as $video) {
            $updatedAt = $video->updated_at;
            self::assertSame('waiting', $video->refresh()->distribution_wait_reason);
            self::assertSame(now()->toDateTimeString(), $video->distribution_checked_at);
            self::assertTrue($updatedAt->equalTo($video->updated_at));
        }
    }

    public function testTheBatchKeepsTheNumbersOfTheRun(): void
    {
        $this->channel('Only', 1);
        $this->video();
        $this->video();

        app(AssignmentDistributor::class)->distribute();

        $stats = Batch::query()->latest('id')->first()?->stats;
        self::assertSame(1, $stats['assigned'] ?? null);
        self::assertSame(1, $stats['waiting'] ?? null);
        self::assertSame(0, $stats['failed'] ?? null);
    }

    public function testAnUploaderWithoutAnyReachableChannelIsCountedAsFailed(): void
    {
        $this->channel('Open', 5);
        $paused = $this->channel('Paused', 5);
        $paused->update(['is_video_reception_paused' => true]);
        $team = Team::factory()->forUser(User::factory()->create())->create();
        $team->channelAssignments()->create(['channel_id' => $paused->getKey(), 'quota' => 5]);
        $video = $this->video($team);

        $result = app(AssignmentDistributor::class)->distribute();

        self::assertSame(1, $result['failed']);
        self::assertSame('failed', $video->refresh()->distribution_wait_reason);
        self::assertSame(0, $result['assigned']);
    }

    public function testScheduledPauseExcludesBothDistributionPoolsUntilItsEndAndKeepsExistingOffers(): void
    {
        $this->freezeSecond();
        $channel = $this->channel('Holiday', 5);
        $team = Team::factory()->forUser(User::factory()->create())->create();
        $team->channelAssignments()->create(['channel_id' => $channel->getKey(), 'quota' => 5]);
        $offer = Assignment::factory()->forChannel($channel)->withBatch()->create();
        $original = $offer->refresh()->getAttributes();
        $start = now()->addHour();
        $end = $start->copy()->addHour();
        $channel->update(['reception_pause_starts_at' => $start, 'reception_pause_ends_at' => $end]);
        self::assertTrue(Channel::query()->isActive()->whereKey($channel)->exists());
        self::assertTrue($team->assignedChannels()->whereKey($channel)->exists());

        $this->video();
        $this->video($team);
        $this->travelTo($start);
        self::assertSame(0, app(AssignmentDistributor::class)->distribute()['assigned']);
        self::assertFalse($team->assignedChannels()->whereKey($channel)->exists());
        self::assertSame($original, $offer->refresh()->getAttributes());

        $this->travelTo($end);
        self::assertSame(2, app(AssignmentDistributor::class)->distribute()['assigned']);
        self::assertTrue($team->assignedChannels()->whereKey($channel)->exists());
    }

    public function testIndefinitePauseSetDuringScheduledPauseSurvivesItsEnd(): void
    {
        $channel = $this->channel('Holiday', 5);
        $channel->update(['reception_pause_starts_at' => now()->subHour(), 'reception_pause_ends_at' => now()->addHour()]);
        $channel->update(['is_video_reception_paused' => true]);
        $this->travel(2)->hours();

        self::assertFalse(Channel::query()->isActive()->whereKey($channel)->exists());
        self::assertTrue($channel->refresh()->is_video_reception_paused);
    }

    private function channel(string $name, int $quota): Channel
    {
        return Channel::factory()->create(['name' => $name, 'weight' => 1, 'weekly_quota' => $quota]);
    }

    private function video(?Team $team = null): Video
    {
        $video = $team instanceof Team
            ? Video::factory()->for($team, 'team')->create(['processing_status' => ProcessingStatusEnum::Completed])
            : Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]);
        Clip::factory()->for($video, 'video')->create();

        return $video;
    }
}
