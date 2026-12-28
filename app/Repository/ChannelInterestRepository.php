<?php

declare(strict_types=1);

namespace App\Repository;

use App\DTO\Channel\ChannelInterestDto;
use App\DTO\Video\VideoClipFactsDto;
use App\Enum\Channel\InterestEnum;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Pivots\ChannelEventCategoryPivot;
use Illuminate\Support\Collection;

/**
 * Reads interest profiles of channels and the clip facts they are compared with.
 */
class ChannelInterestRepository
{
    /**
     * @param Collection<int, Channel> $channels
     * @return array<int, ChannelInterestDto> by channel id
     */
    public function forChannels(Collection $channels): array
    {
        $interests = ChannelEventCategoryPivot::query()
            ->whereIn('channel_id', $channels->map(static fn (Channel $channel): int => (int) $channel->getKey()))
            ->get()
            ->groupBy(['channel_id', static fn (ChannelEventCategoryPivot $row): string => $row->interest->value]);

        return $channels->mapWithKeys(static function (Channel $channel) use ($interests): array {
            $ids = static fn (InterestEnum $interest): array => $interests
                ->get($channel->getKey())
                ?->get($interest->value)
                ?->pluck('event_category_id')->all() ?? [];

            return [(int) $channel->getKey() => new ChannelInterestDto(
                $ids(InterestEnum::PREFERRED),
                $ids(InterestEnum::EXCLUDED),
                $channel->min_clip_seconds,
                $channel->max_clip_seconds,
            )];
        })->all();
    }

    /**
     * @param iterable<int> $videoIds
     * @return array<int, VideoClipFactsDto> by video id
     */
    public function clipFacts(iterable $videoIds): array
    {
        return Clip::query()
            ->whereIn('video_id', $videoIds)
            ->with('categories')
            ->get()
            ->groupBy('video_id')
            ->map(static fn (Collection $clips): VideoClipFactsDto => new VideoClipFactsDto(
                $clips->flatMap(static fn (Clip $clip): array => $clip->categories->modelKeys())
                    ->unique()->values()->all(),
                $clips->pluck('duration')->filter()->values()->all(),
            ))
            ->all();
    }
}
