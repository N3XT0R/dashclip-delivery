<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\DTO\Video\VideoClipFactsDto;
use App\Models\Video;
use Illuminate\Support\Collection;

/**
 * Per-video state for a single distribution run: which channels are blocked for
 * a video, which channels it has already been assigned to (updated as the run
 * proceeds), which channel its submitter asked for, and which channels may get
 * it again in a further round.
 */
class VideoAssignmentContext
{
    /**
     * @param array<int, Collection<int,int>> $blockedByVideo            video_id => blocked channel ids
     * @param array<int, Collection<int,int>> $assignedChannelsByVideo   video_id => already assigned channel ids
     * @param array<int, int>                 $preferredChannelIdByVideo video_id => preferred channel id
     * @param array<int, Collection<int,int>> $repeatableChannelsByVideo video_id => channel ids whose expired offer may be repeated
     * @param array<int, VideoClipFactsDto>   $clipFactsByVideo          video_id => categories and lengths of its clips
     */
    public function __construct(
        public readonly array $blockedByVideo,
        public array $assignedChannelsByVideo,
        public readonly array $preferredChannelIdByVideo,
        public readonly array $repeatableChannelsByVideo = [],
        public readonly array $clipFactsByVideo = [],
    ) {
    }

    /**
     * @param Collection<int, Video> $group
     * @return array<int, VideoClipFactsDto>
     */
    public function clipFactsOf(Collection $group): array
    {
        return $group
            ->map(fn (Video $video): VideoClipFactsDto => $this->clipFactsByVideo[$video->getKey()]
                ?? new VideoClipFactsDto())
            ->all();
    }

    /**
     * Record that a video has been assigned to a channel during this run.
     */
    public function recordAssignment(int $videoId, int $channelId): void
    {
        $this->assignedChannelsByVideo[$videoId] =
            ($this->assignedChannelsByVideo[$videoId] ?? collect())
                ->push($channelId)
                ->unique();
    }
}
