<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Constants\Config\DefaultConfigEntry;
use App\DTO\Video\VideoResubmissionCheckDto;
use App\Enum\StatusEnum;
use App\Enum\Video\VideoResubmissionStateEnum;
use App\Facades\Cfg;
use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Video;
use App\Repository\ChannelVideoBlockRepository;
use App\Repository\VideoResubmissionRepository;
use App\Services\Channel\UploadTargetChannelService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The rules for offering a finished video again: once per video, at the earliest four weeks after
 * its last offer ended, while its files are still stored and a channel is left that may receive it.
 * Channels that downloaded or returned the video never get it again; expired offers only within the
 * configured rounds; channel blocks keep applying.
 */
class VideoResubmissionService
{
    /** Weeks between the end of the last offer and a resubmission. */
    public const int WAITING_WEEKS = 4;

    private const int DEFAULT_ROUNDS = 2;

    public function __construct(
        private readonly VideoResubmissionRepository $resubmissions,
        private readonly UploadTargetChannelService $uploadTargetChannels,
        private readonly ChannelVideoBlockRepository $blocks,
    ) {
    }

    /**
     * The first rule that prevents a resubmission, or allowed with the channels still open.
     */
    public function check(Video $video, User $user): VideoResubmissionCheckDto
    {
        $offers = $video->assignments()->get();
        foreach ($this->preconditions($video, $user, $offers) as $state => $isViolated) {
            if ($isViolated()) {
                return new VideoResubmissionCheckDto(VideoResubmissionStateEnum::from($state));
            }
        }

        $allowedFrom = $this->lastOfferEnd($offers)->copy()->addWeeks(self::WAITING_WEEKS);
        if ($allowedFrom->isFuture()) {
            return new VideoResubmissionCheckDto(VideoResubmissionStateEnum::WAITING_PERIOD, $allowedFrom);
        }

        $openChannels = $this->openChannelCount($video, $offers);

        return new VideoResubmissionCheckDto(
            $openChannels > 0 ? VideoResubmissionStateEnum::ALLOWED : VideoResubmissionStateEnum::NO_CHANNEL_LEFT,
            null,
            $openChannels,
        );
    }

    /**
     * Rules that need no dates, in the order they are explained to the submitter.
     *
     * @param Collection<int, Assignment> $offers
     * @return array<string, callable(): bool> whether each rule is violated, by state
     */
    private function preconditions(Video $video, User $user, Collection $offers): array
    {
        return [
            VideoResubmissionStateEnum::NOT_PERMITTED->value => static fn (): bool => !$video->clipsWithTrashed()
                ->where('user_id', $user->getKey())
                ->exists(),
            VideoResubmissionStateEnum::ALREADY_RESUBMITTED->value => fn (): bool => $this->resubmissions->exists($video),
            VideoResubmissionStateEnum::STILL_IN_DISTRIBUTION->value => fn (): bool => !$video->trashed()
                || $offers->contains(fn (Assignment $offer): bool => $this->isOpen($offer)),
            VideoResubmissionStateEnum::NEVER_DISTRIBUTED->value => static fn (): bool => $offers->isEmpty(),
            VideoResubmissionStateEnum::FILES_REMOVED->value => static fn (): bool => $video->processing_status
                === ProcessingStatusEnum::Deleted,
        ];
    }

    private function isOpen(Assignment $offer): bool
    {
        return in_array($offer->status, StatusEnum::getReturnableStatuses(), true)
            && ($offer->expires_at === null || $offer->expires_at->isFuture());
    }

    /**
     * @param Collection<int, Assignment> $offers
     */
    private function lastOfferEnd(Collection $offers): CarbonInterface
    {
        return $offers
            ->map(static fn (Assignment $offer): CarbonInterface => $offer->status === StatusEnum::REJECTED->value
                ? $offer->updated_at
                : ($offer->expires_at ?? $offer->updated_at))
            ->max();
    }

    /**
     * Reachable channels without a block that never had the video, or whose expired offer has a
     * round left.
     *
     * @param Collection<int, Assignment> $offers
     */
    private function openChannelCount(Video $video, Collection $offers): int
    {
        $rounds = max(1, (int) Cfg::get(DefaultConfigEntry::DISTRIBUTION_ROUNDS, 'default', self::DEFAULT_ROUNDS, true));
        $closed = $offers
            ->reject(static fn (Assignment $offer): bool => $offer->status === StatusEnum::EXPIRED->value
                && (int) $offer->offer_round < $rounds)
            ->pluck('channel_id')
            ->map(static fn (mixed $id): int => (int) $id);
        $blocked = collect($this->blocks->preloadActiveBlocks(collect([$video]))[$video->getKey()] ?? [])
            ->map(static fn (mixed $id): int => (int) $id);

        return $this->uploadTargetChannels->getSelectableChannels($video->team()->first())
            ->map(static fn ($channel): int => (int) $channel->getKey())
            ->diff($closed)
            ->diff($blocked)
            ->count();
    }
}
