<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\DTO\Channel\ChannelInterestDto;
use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\EventCategory;
use App\Models\Video;
use App\Services\AssignmentDistributor;
use App\Services\DistributionSimulationService;
use Tests\DatabaseTestCase;

final class ChannelInterestDistributionTest extends DatabaseTestCase
{
    private Channel $channel;

    private Channel $other;

    private EventCategory $wildlife;

    protected function setUp(): void
    {
        parent::setUp();
        Channel::query()->delete();
        $this->channel = Channel::factory()->create(['name' => 'Wildlife TV', 'weight' => 1, 'weekly_quota' => 40]);
        $this->other = Channel::factory()->create(['name' => 'Other', 'weight' => 1, 'weekly_quota' => 40]);
        $this->wildlife = EventCategory::query()->where('slug', 'wildlife')->sole();
    }

    public function testExcludedCategoriesAreNeverOfferedNotEvenAsAWish(): void
    {
        $this->channel->excludedCategories()->attach($this->wildlife);
        foreach (range(1, 6) as $ignored) {
            $this->video(isWildlife: true);
        }
        $this->video(isWildlife: true, clip: ['preferred_channel_id' => $this->channel->getKey()]);

        $this->distribute();

        self::assertSame(0, $this->offers($this->channel));
        self::assertSame(7, $this->offers($this->other));
        self::assertSame(['matched' => 0, 'excluded' => 7], $this->profileCounts($this->channel));
        self::assertSame(['matched' => 0, 'excluded' => 0], $this->profileCounts($this->other));
    }

    public function testPreferredCategoriesComeFirstWithoutEndingTheRotation(): void
    {
        $this->channel->preferredCategories()->attach($this->wildlife);
        foreach (range(1, 30) as $ignored) {
            $this->video(isWildlife: true);
        }

        $this->distribute();

        $preferred = $this->offers($this->channel);
        self::assertGreaterThanOrEqual(18, $preferred);
        self::assertLessThanOrEqual(22, $preferred);
        self::assertSame(30 - $preferred, $this->offers($this->other));
        self::assertSame(['matched' => $preferred, 'excluded' => 0], $this->profileCounts($this->channel));
    }

    public function testAPreferenceDoesNotOverrideAnotherWishedChannelOrTheQuota(): void
    {
        $this->channel->preferredCategories()->attach($this->wildlife);
        $this->channel->update(['weekly_quota' => 1]);
        $wished = $this->video(isWildlife: true, clip: ['preferred_channel_id' => $this->other->getKey()]);
        foreach (range(1, 5) as $ignored) {
            $this->video(isWildlife: true);
        }

        $this->distribute();

        self::assertSame(1, $this->offers($this->channel));
        self::assertDatabaseHas('assignments', [
            'video_id' => $wished->getKey(),
            'channel_id' => $this->other->getKey(),
        ]);
    }

    public function testClipsOutsideTheWantedLengthAreHeldBackAndUnknownLengthsAreNot(): void
    {
        $this->other->delete();
        $this->channel->update(['min_clip_seconds' => 10, 'max_clip_seconds' => 60]);
        $fitting = $this->video(clip: ['start_sec' => 0, 'end_sec' => 60]);
        $unknown = $this->video(clip: ['start_sec' => null, 'end_sec' => null]);
        $this->video(clip: ['start_sec' => 0, 'end_sec' => 9]);
        $this->video(clip: ['start_sec' => 0, 'end_sec' => 61]);

        $this->distribute();

        self::assertEqualsCanonicalizing(
            [$fitting->getKey(), $unknown->getKey()],
            Assignment::query()->pluck('video_id')->all(),
        );
    }

    public function testTheTrialRunShowsAChangedProfileAndSavesNothing(): void
    {
        foreach (range(1, 4) as $ignored) {
            $this->video(isWildlife: true);
        }

        $comparison = $this->app->make(DistributionSimulationService::class)->compare([], [
            $this->channel->getKey() => new ChannelInterestDto(
                excludedCategoryIds: [$this->wildlife->getKey()],
                minSeconds: 5,
            ),
        ]);

        self::assertSame(2, $comparison->current->offersOf($this->channel->getKey()));
        self::assertSame(0, $comparison->scenario->offersOf($this->channel->getKey()));
        self::assertSame(0, $this->channel->excludedCategories()->count());
        self::assertNull($this->channel->refresh()->min_clip_seconds);
        self::assertSame(0, Assignment::query()->count());
    }

    private function distribute(): void
    {
        $this->app->make(AssignmentDistributor::class)->distribute();
    }

    private function offers(Channel $channel): int
    {
        return Assignment::query()->where('channel_id', $channel->getKey())->count();
    }

    /**
     * @return array{matched: int, excluded: int}
     */
    private function profileCounts(Channel $channel): array
    {
        $report = json_decode((string) Batch::query()->latest('id')->value('distribution_report'), true);
        $row = collect($report['rows'])->firstWhere('id', $channel->getKey());

        return ['matched' => $row['matched'], 'excluded' => $row['excluded']];
    }

    /**
     * @param array<string, mixed> $clip
     */
    private function video(bool $isWildlife = false, array $clip = []): Video
    {
        $video = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]);
        $created = Clip::factory()->for($video, 'video')->create($clip);
        if ($isWildlife) {
            $created->categories()->attach($this->wildlife);
        }

        return $video;
    }
}
