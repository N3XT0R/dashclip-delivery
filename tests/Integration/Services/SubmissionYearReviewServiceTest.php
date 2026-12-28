<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Services\SubmissionStatisticsService;
use App\Services\SubmissionYearReviewService;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

final class SubmissionYearReviewServiceTest extends DatabaseTestCase
{
    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 12:00:00');
        $this->user = User::factory()->create();
        $this->team = Team::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testCountsTheYearByMonthLikeTheStatistics(): void
    {
        $north = Channel::factory()->create(['name' => 'North']);
        $south = Channel::factory()->create(['name' => 'South']);
        $december = $this->video('2025-12-20 10:00:00');
        $this->download($this->offer($december, $north, '2025-12-22 10:00:00'), '2026-01-05 10:00:00');
        $march = $this->video('2026-03-02 10:00:00');
        $marchNorth = $this->offer($march, $north, '2026-03-03 10:00:00');
        $this->offer($march, $south, '2026-03-04 10:00:00');
        $this->download($marchNorth, '2026-03-05 10:00:00');
        $this->download($marchNorth, '2026-03-20 10:00:00');
        $this->video('2026-07-10 10:00:00');

        $review = $this->service()->review($this->user, $this->team, 2026);

        self::assertSame(['submitted' => 2, 'offered' => 1, 'downloaded' => 2], $review->statistics->totals);
        self::assertSame(2, $review->channelsReached());
        self::assertSame(['month' => 1, 'submitted' => 0, 'offered' => 0, 'downloaded' => 1], $review->months[0]);
        self::assertSame(['month' => 3, 'submitted' => 1, 'offered' => 1, 'downloaded' => 1], $review->months[2]);
        self::assertSame(['month' => 7, 'submitted' => 1, 'offered' => 0, 'downloaded' => 0], $review->months[6]);
        self::assertCount(12, $review->months);
        self::assertEquals(
            $this->app->make(SubmissionStatisticsService::class)
                ->summarize($this->user, $this->team, Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31')),
            $review->statistics,
        );
        self::assertSame(1, $this->service()->review($this->user, $this->team, 2025)->statistics->totals['submitted']);
    }

    public function testOffersTheYearsSinceTheFirstVideo(): void
    {
        self::assertSame([2026], $this->service()->selectableYears($this->user, $this->team));
        self::assertTrue($this->service()->review($this->user, $this->team, 2026)->isEmpty());

        $this->video('2024-05-01 10:00:00');

        self::assertSame([2026, 2025, 2024], $this->service()->selectableYears($this->user, $this->team));
    }

    public function testCountsUsagesInTheYearTheyWereShared(): void
    {
        $channel = Channel::factory()->create();
        $video = $this->video('2025-05-01 10:00:00');
        $this->offer($video, $channel, '2025-05-02 10:00:00')
            ->forceFill(['usage_reference' => 'Folge 1', 'usage_shared_at' => '2026-02-01 10:00:00'])->save();
        $this->offer($video, Channel::factory()->create(), '2025-05-02 10:00:00')
            ->forceFill(['usage_reference' => 'nicht freigegeben'])->save();

        $review = $this->service()->review($this->user, $this->team, 2026);

        self::assertSame(1, $review->publications);
        self::assertFalse($review->isEmpty());
        self::assertSame(0, $this->service()->review($this->user, $this->team, 2025)->publications);
    }

    private function service(): SubmissionYearReviewService
    {
        return $this->app->make(SubmissionYearReviewService::class);
    }

    private function video(string $createdAt): Video
    {
        return Video::factory()->for($this->team, 'team')->withClips(1, $this->user)->create(['created_at' => $createdAt]);
    }

    private function offer(Video $video, Channel $channel, string $createdAt): Assignment
    {
        return Assignment::factory()->forVideo($video)->forChannel($channel)->create(['created_at' => $createdAt]);
    }

    private function download(Assignment $assignment, string $at): void
    {
        Download::factory()->forAssignment($assignment)->at(Carbon::parse($at))->create();
    }
}
