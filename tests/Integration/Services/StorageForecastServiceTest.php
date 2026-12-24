<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Constants\Config\DefaultConfigEntry;
use App\DTO\Health\StorageForecastDto;
use App\Enum\ProcessingStatusEnum;
use App\Facades\Cfg;
use App\Models\Video;
use App\Services\StorageForecastService;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

final class StorageForecastServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 12:00:00');
        Cfg::set(DefaultConfigEntry::POST_EXPIRY_RETENTION_WEEKS, 6, 'default', 'int');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testProjectsGrowthAndReleasesOfAStorageTarget(): void
    {
        $this->video(1000, ['created_at' => '2026-10-01 10:00:00']);
        $this->video(2800, ['created_at' => '2026-12-10 10:00:00']);
        $this->video(500, ['created_at' => '2026-10-01 10:00:00', 'deleted_at' => '2026-11-01 10:00:00']);
        $this->video(400, ['created_at' => '2026-10-01 10:00:00', 'deleted_at' => '2026-12-10 10:00:00']);
        $this->video(700, [
            'created_at' => '2026-09-01 10:00:00',
            'deleted_at' => '2026-10-01 10:00:00',
            'processing_status' => ProcessingStatusEnum::Deleted,
            'updated_at' => '2026-12-08 10:00:00',
        ]);

        $forecast = $this->forecastOf('local');

        self::assertSame(4700, $forecast->storedBytes);
        self::assertSame(3000, $forecast->growthBytes);
        self::assertSame(500, $forecast->releaseBytes);
        self::assertSame(28, $forecast->historyDays);
        self::assertFalse($forecast->isShortHistory);
        self::assertNotNull($forecast->totalBytes);
        self::assertSame($forecast->freeBytes - 3000, $forecast->projectedFreeBytes);
        self::assertCount(9, $forecast->weeks);
        self::assertSame(['week' => '19.10.2026', 'added' => 0, 'released' => 0], $forecast->weeks[0]);
        self::assertSame(['week' => '07.12.2026', 'added' => 2800, 'released' => 700], $forecast->weeks[7]);
    }

    public function testMarksAShortHistoryAndAnUnknownCapacity(): void
    {
        $this->video(100, ['disk' => 'archive', 'created_at' => '2026-12-12 10:00:00']);
        $this->video(900, ['disk' => 'fresh', 'created_at' => '2026-12-16 12:00:00']);

        $archive = $this->forecastOf('archive');
        $fresh = $this->forecastOf('fresh');

        self::assertSame(4, $archive->historyDays);
        self::assertTrue($archive->isShortHistory);
        self::assertSame(750, $archive->growthBytes);
        self::assertNull($archive->freeBytes);
        self::assertNull($archive->projectedFreeBytes);
        self::assertSame(0, $fresh->growthBytes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function video(int $bytes, array $attributes): void
    {
        Video::factory()->create(['disk' => 'local', 'bytes' => $bytes, ...$attributes]);
    }

    private function forecastOf(string $disk): StorageForecastDto
    {
        $forecasts = collect($this->app->make(StorageForecastService::class)->forecast())->keyBy('disk');
        self::assertTrue($forecasts->has($disk));

        return $forecasts->get($disk);
    }
}
