<?php

declare(strict_types=1);

namespace App\Services;

use App\Application\Cleanup\PurgeDeletedVideosUseCase;
use App\DTO\Health\StorageForecastDto;
use App\Repository\StorageForecastRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Estimates per storage target how much space the next 30 days take and release.
 */
class StorageForecastService
{
    /** Days ahead the forecast covers. */
    public const int HORIZON_DAYS = 30;

    /** Days of recent intake the daily growth is averaged over. */
    public const int ESTIMATE_DAYS = 28;

    /** Weeks shown in the history. */
    private const int HISTORY_WEEKS = 8;

    public function __construct(
        private readonly StorageForecastRepository $storage,
        private readonly PurgeDeletedVideosUseCase $purge,
    ) {
    }

    /**
     * @return list<StorageForecastDto> one forecast per storage target that holds videos
     */
    public function forecast(): array
    {
        $now = CarbonImmutable::now();
        $historyStart = $now->subWeeks(self::HISTORY_WEEKS)->startOfWeek();
        $added = $this->storage->addedSince($historyStart);
        $released = $this->storage->releasedSince($historyStart);
        $releases = $this->storage->pendingReleases(
            $now->addDays(self::HORIZON_DAYS)->subWeeks($this->purge->retentionWeeks())
        );
        $oldest = $this->storage->oldestVideo();

        return $this->storage->storedBytes()
            ->map(function (int $stored, string $disk) use ($now, $historyStart, $added, $released, $releases, $oldest): StorageForecastDto {
                $historyDays = (int) min(self::ESTIMATE_DAYS, $oldest->get($disk, $now)->diffInDays($now));
                $recentIntake = $this->bytesOf($added, $disk, $now->subDays(self::ESTIMATE_DAYS));
                $growth = $historyDays > 0 ? (int) round($recentIntake / $historyDays * self::HORIZON_DAYS) : 0;
                [$free, $total] = $this->capacityOf($disk);

                return new StorageForecastDto(
                    disk: $disk,
                    storedBytes: $stored,
                    freeBytes: $free,
                    totalBytes: $total,
                    growthBytes: $growth,
                    releaseBytes: $releases->get($disk, 0),
                    projectedFreeBytes: $free === null ? null : $free - $growth,
                    historyDays: $historyDays,
                    isShortHistory: $historyDays < self::ESTIMATE_DAYS,
                    weeks: $this->weeks($historyStart, $now, $disk, $added, $released),
                );
            })
            ->values()
            ->all();
    }

    /**
     * @param Collection<int, object> $rows
     */
    private function bytesOf(Collection $rows, string $disk, CarbonImmutable $since): int
    {
        return (int) $rows
            ->filter(static fn (object $row): bool => $row->disk === $disk && CarbonImmutable::parse($row->at)->greaterThanOrEqualTo($since))
            ->sum('bytes');
    }

    /**
     * @param Collection<int, object> $added
     * @param Collection<int, object> $released
     * @return list<array{week: string, added: int, released: int}>
     */
    private function weeks(CarbonImmutable $from, CarbonImmutable $until, string $disk, Collection $added, Collection $released): array
    {
        $weekOf = static fn (object $row): string => CarbonImmutable::parse($row->at)->startOfWeek()->format('d.m.Y');
        $addedPerWeek = $added->where('disk', $disk)->groupBy($weekOf)->map->sum('bytes');
        $releasedPerWeek = $released->where('disk', $disk)->groupBy($weekOf)->map->sum('bytes');

        $weeks = [];
        for ($week = $from; $week <= $until; $week = $week->addWeek()) {
            $label = $week->format('d.m.Y');
            $weeks[] = [
                'week' => $label,
                'added' => (int) $addedPerWeek->get($label, 0),
                'released' => (int) $releasedPerWeek->get($label, 0),
            ];
        }

        return $weeks;
    }

    /**
     * @return array{0: int|null, 1: int|null} free space and capacity of a local target, unknown otherwise
     */
    private function capacityOf(string $disk): array
    {
        $config = config("filesystems.disks.{$disk}");
        $root = is_array($config) && ($config['driver'] ?? null) === 'local' ? (string) ($config['root'] ?? '') : '';

        if ($root === '' || !is_dir($root)) {
            return [null, null];
        }

        $free = disk_free_space($root);
        $total = disk_total_space($root);

        return [$free === false ? null : (int) $free, $total === false ? null : (int) $total];
    }
}
