<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Console\Commands\AssignDistribute;
use App\Enum\ProcessingStatusEnum;
use App\Exceptions\Distribution\DistributionAlreadyRunningException;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Video;
use App\Services\DistributionSimulationService;
use Illuminate\Console\CacheCommandMutex;
use Tests\DatabaseTestCase;

final class DistributionSimulationServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Channel::query()->delete();
    }

    public function testComparesBothQuotasOnTheSameDataAndChangesNothing(): void
    {
        $first = $this->channel('First', 1);
        $second = $this->channel('Second', 1);
        $videos = [$this->video(), $this->video(), $this->video()];

        $comparison = $this->app->make(DistributionSimulationService::class)->compare([$first->getKey() => 3]);

        self::assertSame(2, $comparison->current->totals['assigned']);
        self::assertSame(1, $comparison->current->totals['waiting']);
        self::assertSame(1, $comparison->current->offersOf($first->getKey()));
        self::assertSame(1, $comparison->current->offersOf($second->getKey()));
        self::assertSame(3, $comparison->scenario->totals['assigned']);
        self::assertSame(0, $comparison->scenario->totals['waiting']);
        self::assertSame(3, array_sum($comparison->scenario->offersByChannel));
        self::assertSame(
            ['name' => 'First', 'quota' => 1, 'scenario_quota' => 3],
            $comparison->channels[$first->getKey()],
        );
        self::assertSame(1, $comparison->channels[$second->getKey()]['scenario_quota']);

        self::assertSame(0, Assignment::query()->count());
        self::assertSame(0, Batch::query()->count());
        self::assertSame(1, $first->refresh()->weekly_quota);
        foreach ($videos as $video) {
            self::assertNull($video->refresh()->distribution_wait_reason);
        }
    }

    public function testUnchangedQuotasGiveTheSameResultAlthoughChannelsAreDrawn(): void
    {
        foreach (range(1, 6) as $number) {
            $this->channel('Channel ' . $number, 20);
        }
        foreach (range(1, 12) as $ignored) {
            $this->video();
        }

        $comparison = $this->app->make(DistributionSimulationService::class)->compare([]);

        self::assertSame(12, $comparison->current->totals['assigned']);
        self::assertSame($comparison->current->offersByChannel, $comparison->scenario->offersByChannel);
    }

    public function testRefusesWhileARealDistributionRuns(): void
    {
        $mutex = $this->app->make(CacheCommandMutex::class);
        $command = $this->app->make(AssignDistribute::class);
        $mutex->create($command);

        try {
            $this->expectException(DistributionAlreadyRunningException::class);
            $this->app->make(DistributionSimulationService::class)->compare([]);
        } finally {
            $mutex->forget($command);
        }
    }

    private function channel(string $name, int $quota): Channel
    {
        return Channel::factory()->create(['name' => $name, 'weight' => 1, 'weekly_quota' => $quota]);
    }

    private function video(): Video
    {
        $video = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]);
        Clip::factory()->for($video, 'video')->create();

        return $video;
    }
}
