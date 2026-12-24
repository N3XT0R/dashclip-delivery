<?php

declare(strict_types=1);

namespace App\Repository;

use App\Filament\Standard\Exports\OfferExporter;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

final readonly class OfferDownloadRepository
{
    public function __construct(private AssignmentRepository $assignments)
    {
    }

    /**
     * Only list the creator's requests in the verified channel, including one day of expired requests.
     *
     * @return Builder<Export>
     */
    public function forChannel(User $user, ?Channel $channel): Builder
    {
        return Export::query()
            ->whereBelongsTo($user, 'user')
            ->where('exporter', OfferExporter::class)
            ->whereNotNull('offer_channel_id')
            ->where('offer_channel_id', $channel?->getKey())
            ->where('created_at', '>', now()->subDays(2))
            ->withCasts(['offer_assignment_ids' => 'array']);
    }

    /**
     * Look up only the titles of offers still belonging to this request's channel.
     *
     * @return array<int, string|null> Video titles keyed by assignment ID.
     */
    public function titles(Export $export): array
    {
        return Assignment::query()
            ->where('channel_id', $export->offer_channel_id)
            ->whereKey($export->offer_assignment_ids)
            ->with('videoWithTrashed:id,original_name')
            ->get(['id', 'video_id'])
            ->pluck('videoWithTrashed.original_name', 'id')
            ->all();
    }

    /**
     * Resolve the original selection again against current availability before dispatching an export.
     *
     * @return Builder<Assignment>|null Null when no requested offer remains downloadable.
     */
    public function retryQuery(Export $export, Channel $channel): ?Builder
    {
        $items = $this->assignments->fetchDownloadableForChannel($channel, collect($export->offer_assignment_ids));

        return $items->isEmpty() ? null : Assignment::query()
            ->where('channel_id', $channel->getKey())
            ->whereKey($items->modelKeys());
    }
}
