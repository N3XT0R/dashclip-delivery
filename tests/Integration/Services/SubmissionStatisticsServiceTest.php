<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\DTO\Statistics\SubmissionStatisticsDto;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Services\SubmissionStatisticsService;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

final class SubmissionStatisticsServiceTest extends DatabaseTestCase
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

    public function testCountsDistinctVideosPerWeekAndChannel(): void
    {
        $north = Channel::factory()->create(['name' => 'North']);
        $south = Channel::factory()->create(['name' => 'South']);

        $popular = $this->video('2026-12-01 10:00:00');
        $popularNorth = $this->offer($popular, $north, '2026-12-02 10:00:00');
        $this->offer($popular, $south, '2026-12-09 10:00:00');
        $this->download($popularNorth, '2026-12-03 10:00:00');
        $this->download($popularNorth, '2026-12-10 10:00:00');

        $finished = $this->video('2026-12-08 09:00:00');
        $this->download($this->offer($finished, $north, '2026-12-08 12:00:00'), '2026-12-08 13:00:00');
        $finished->delete();

        $this->video('2026-12-15 09:00:00');

        $statistics = $this->summarize('2026-12-01', '2026-12-16');

        self::assertSame(['submitted' => 3, 'offered' => 2, 'downloaded' => 2], $statistics->totals);
        self::assertSame([
            ['week' => '2026-11-30', 'label' => '30.11.2026', 'submitted' => 1, 'offered' => 1, 'downloaded' => 1],
            ['week' => '2026-12-07', 'label' => '07.12.2026', 'submitted' => 1, 'offered' => 2, 'downloaded' => 2],
            ['week' => '2026-12-14', 'label' => '14.12.2026', 'submitted' => 1, 'offered' => 0, 'downloaded' => 0],
        ], $statistics->weeks);
        self::assertSame([
            ['channel' => 'North', 'offered' => 2, 'downloaded' => 2],
            ['channel' => 'South', 'offered' => 1, 'downloaded' => 0],
        ], $statistics->channels);
        self::assertFalse($statistics->isEmpty());
    }

    public function testOnlyCountsTheUsersVideosOfTheSelectedTeamInThePeriod(): void
    {
        $channel = Channel::factory()->create();
        $this->video('2026-11-20 10:00:00');
        $otherTeam = Video::factory()->withClips(1, $this->user)->create(['created_at' => '2026-12-05 10:00:00']);
        $this->offer($otherTeam, $channel, '2026-12-05 11:00:00');
        $colleague = Video::factory()->for($this->team, 'team')->withClips(1, User::factory()->create())
            ->create(['created_at' => '2026-12-05 10:00:00']);
        $this->offer($colleague, $channel, '2026-12-05 11:00:00');

        $statistics = $this->summarize('2026-12-01', '2026-12-16');

        self::assertSame(['submitted' => 0, 'offered' => 0, 'downloaded' => 0], $statistics->totals);
        self::assertSame([], $statistics->channels);
        self::assertTrue($statistics->isEmpty());
    }

    public function testTheLastDayOfThePeriodIsIncluded(): void
    {
        $this->video('2026-12-16 23:30:00');

        self::assertSame(1, $this->summarize('2026-12-16', '2026-12-16')->totals['submitted']);
    }

    private function summarize(string $from, string $until): SubmissionStatisticsDto
    {
        return $this->app->make(SubmissionStatisticsService::class)
            ->summarize($this->user, $this->team, Carbon::parse($from), Carbon::parse($until));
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
