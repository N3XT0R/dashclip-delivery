<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\Offer\OfferReturnReasonEnum;
use App\Models\Assignment;
use App\Models\OfferReturn;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OfferReturnRepository
{
    public function record(Assignment $offer, ?OfferReturnReasonEnum $reason): OfferReturn
    {
        return OfferReturn::query()->create([
            'assignment_id' => $offer->getKey(),
            'channel_id' => $offer->channel_id,
            'offer_round' => max(1, (int) $offer->offer_round),
            'reason' => $reason,
        ]);
    }

    /**
     * @return Collection<int, object{channel: string, reason: string|null, returns: int}> returns since the time,
     *     by channel and reason, most frequent first
     */
    public function summarySince(CarbonInterface $since): Collection
    {
        return OfferReturn::query()
            ->join('channels', 'channels.id', '=', 'offer_returns.channel_id')
            ->where('offer_returns.created_at', '>=', $since)
            ->groupBy('channels.name', 'offer_returns.reason')
            ->orderByDesc('returns')
            ->orderBy('channels.name')
            ->toBase()
            ->get(['channels.name as channel', 'offer_returns.reason', DB::raw('COUNT(*) AS returns')]);
    }
}
