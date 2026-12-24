<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\ProcessingStatusEnum;
use App\Models\Video;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reads stored, added and released video bytes per storage target. Deleted videos keep their files
 * until the retention ends; only the processing status "deleted" marks removed files.
 */
class StorageForecastRepository
{
    /**
     * @return Collection<string, int> bytes of the files still stored, by storage target
     */
    public function storedBytes(): Collection
    {
        return $this->sumPerDisk($this->withFiles(Video::withTrashed()));
    }

    /**
     * @return Collection<string, CarbonInterface> creation time of the oldest video, by storage target
     */
    public function oldestVideo(): Collection
    {
        return Video::withTrashed()
            ->selectRaw('disk, MIN(created_at) AS oldest')
            ->groupBy('disk')
            ->pluck('oldest', 'disk')
            ->map(static fn (string $oldest): CarbonInterface => Carbon::parse($oldest));
    }

    /**
     * @return Collection<int, object{disk: string, bytes: int|null, at: string}> videos added since the time
     */
    public function addedSince(CarbonInterface $since): Collection
    {
        return Video::withTrashed()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->get(['disk', 'bytes', 'created_at as at']);
    }

    /**
     * @return Collection<int, object{disk: string, bytes: int|null, at: string}> files removed since the time
     */
    public function releasedSince(CarbonInterface $since): Collection
    {
        return Video::withTrashed()
            ->where('processing_status', ProcessingStatusEnum::Deleted->value)
            ->where('updated_at', '>=', $since)
            ->toBase()
            ->get(['disk', 'bytes', 'updated_at as at']);
    }

    /**
     * @param CarbonInterface $deletedBefore videos deleted up to this time reach the end of their retention in time
     * @return Collection<string, int> bytes of the files that will be removed, by storage target
     */
    public function pendingReleases(CarbonInterface $deletedBefore): Collection
    {
        return $this->sumPerDisk(
            $this->withFiles(Video::onlyTrashed())->where('deleted_at', '<=', $deletedBefore)
        );
    }

    /**
     * @param Builder<Video> $query
     * @return Builder<Video>
     */
    private function withFiles(Builder $query): Builder
    {
        return $query->where(static fn (Builder $files): Builder => $files
            ->whereNull('processing_status')
            ->orWhere('processing_status', '!=', ProcessingStatusEnum::Deleted->value));
    }

    /**
     * @param Builder<Video> $query
     * @return Collection<string, int>
     */
    private function sumPerDisk(Builder $query): Collection
    {
        return $query->selectRaw('disk, COALESCE(SUM(bytes), 0) AS total')
            ->groupBy('disk')
            ->pluck('total', 'disk')
            ->map(static fn (mixed $total): int => (int) $total);
    }
}
