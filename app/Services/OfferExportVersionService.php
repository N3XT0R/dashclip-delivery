<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Video;
use Closure;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Binds private export archives to monotone video revisions, including builds still in flight. */
final class OfferExportVersionService
{
    /**
     * Persist the revisions before building and use exactly those video records for packing.
     * @param Collection<int, Assignment> $items
     */
    public function capture(Export $export, Collection $items): void
    {
        DB::transaction(function () use ($export, $items): void {
            $videos = Video::withTrashed()->whereIn('id', $items->pluck('video_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $versions = [];
            foreach ($items as $item) {
                $video = $videos->get($item->video_id);
                $item->setRelation('video', $video);
                $item->setRelation('videoWithTrashed', $video);
                if ($video !== null) {
                    $versions[(string) $video->getKey()] = (int) $video->delivery_revision;
                }
            }
            $export->forceFill(['video_versions' => json_encode($versions, JSON_THROW_ON_ERROR)])->save();
        });
    }

    /**
     * Validate and publish, or authorize a download, under the same video locks used by switching.
     * Legacy archives without a manifest expire rather than being silently grandfathered in.
     * @param Closure(): mixed $action executed only while every captured revision is current
     * @param list<int>|null $packedVideoIds restrict publication to the videos actually packed
     * @return mixed false for a stale archive, otherwise the action result
     */
    public function whileCurrent(Export $export, Closure $action, ?array $packedVideoIds = null): mixed
    {
        $manifest = $export->getAttribute('video_versions');
        if ($manifest === null) {
            return false;
        }
        /** @var array<int|string, int> $versions */
        $versions = json_decode($manifest, true, flags: JSON_THROW_ON_ERROR);

        if ($packedVideoIds !== null) {
            if (array_diff($packedVideoIds, array_keys($versions)) !== []) {
                return false;
            }
            $versions = array_intersect_key($versions, array_fill_keys($packedVideoIds, true));
        }

        return DB::transaction(function () use ($export, $versions, $action, $packedVideoIds): mixed {
            $videos = Video::withTrashed()->whereIn('id', array_keys($versions))
                ->orderBy('id')->lockForUpdate()->get();
            if ($videos->count() !== count($versions)) {
                return false;
            }
            foreach ($videos as $video) {
                if ((int) $video->delivery_revision !== $versions[$video->getKey()]) {
                    return false;
                }
            }

            if ($packedVideoIds !== null) {
                $export->forceFill(['video_versions' => json_encode($versions, JSON_THROW_ON_ERROR)])->save();
            }

            return $action();
        });
    }
}
