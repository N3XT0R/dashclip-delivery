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

final class DistributionReportServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        Channel::query()->delete();
    }

    public function testTheRunKeepsAvailablePlacesAndTheAgeOfTheOutstandingFirstOffers(): void
    {
        $channel = Channel::factory()->withQuota(2)->create();
        Assignment::factory()->forChannel($channel)->create();
        Channel::factory()->paused()->create(['name' => 'Holiday']);
        $this->video();
        $this->video();
        Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed, 'created_at' => now()->subHour()]);

        $report = $this->runReport();
        $rows = collect($report['rows'])->keyBy('channel');

        self::assertSame(1, $rows[$channel->name]['places']);
        self::assertSame(1, $rows[$channel->name]['rotation']);
        self::assertSame(100, $rows[$channel->name]['usage']);
        self::assertTrue($rows['Holiday']['paused']);
        self::assertSame(0, $rows['Holiday']['places']);
        self::assertNull($rows['Holiday']['usage']);
        self::assertSame(2, $report['waiting']);
        self::assertSame(1, $report['week']);
        self::assertSame(192, $report['hours']);
    }

    public function testTeamPlacesAndPreferredOffersRemainDistinctFromTheRegularPool(): void
    {
        $team = Team::factory()->forUser(User::factory()->create())->create();
        $channel = Channel::factory()->withQuota(7)->create();
        $team->channelAssignments()->create(['channel_id' => $channel->getKey(), 'quota' => 2]);
        $this->video($team, $channel);
        $this->video();

        $report = $this->runReport();
        $rows = collect($report['rows']);
        $teamRow = $rows->firstWhere('team', $team->name);
        self::assertSame(2, $teamRow['places']);
        self::assertSame(1, $teamRow['preferred']);
        self::assertSame(0, $teamRow['rotation']);
        self::assertSame(50, $teamRow['usage']);
        self::assertSame(1, $rows->firstWhere('team', null)['rotation']);
        self::assertSame(0, $report['waiting']);
        self::assertNull($report['hours']);
    }

    public function testMaximumOverridesAreEffectivelyUnlimitedEvenAcrossMultipleUploaders(): void
    {
        Channel::factory()->create();
        $this->video();
        $this->video();

        $report = $this->runReport(PHP_INT_MAX);

        self::assertNull($report['rows'][0]['places']);
        self::assertNull($report['rows'][0]['usage']);
        self::assertSame(2, $report['rows'][0]['assigned']);
    }

    public function testAnOverrideResetsPlacesPerUploader(): void
    {
        Channel::factory()->withQuota(0)->create();
        $this->video();
        $this->video();

        $report = $this->runReport(2);

        self::assertSame(4, $report['rows'][0]['places']);
        self::assertSame(2, $report['rows'][0]['rotation']);
        self::assertSame(50, $report['rows'][0]['usage']);
    }

    private function video(?Team $team = null, ?Channel $preferred = null): void
    {
        $video = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Completed,
            'created_at' => now()->subHours(192),
            'team_id' => $team?->getKey(),
        ]);
        Clip::factory()->forVideo($video)->for(User::factory())->create(['preferred_channel_id' => $preferred?->getKey()]);
    }

    /** @return array<string, mixed> */
    private function runReport(?int $override = null): array
    {
        $this->app->make(AssignmentDistributor::class)->distribute($override);

        return Batch::query()->withCasts(['distribution_report' => 'array'])->latest('id')->firstOrFail()->distribution_report;
    }
}
