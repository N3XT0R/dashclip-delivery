<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\Channel\ChannelApplicationRequestDto;
use App\DTO\ChannelPoolDto;
use App\DTO\Video\VideoClipFactsDto;
use App\Enum\Channel\ApplicationEnum;
use App\Enum\UploaderTypeEnum;
use App\Models\Channel;
use App\Models\ChannelApplication;
use App\Models\User;
use App\Models\Video;
use App\ValueObjects\VideoAssignmentContext;
use App\Repository\AssignmentRepository;
use App\Repository\ChannelInterestRepository;
use App\Repository\ChannelRepository;
use App\Repository\TeamRepository;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Random\Randomizer;

class ChannelService
{
    /**
     * Position factor of a channel that prefers a category of the group. It moves ahead of channels
     * with about the same number of offers, while every further offer still puts it back.
     */
    private const float PREFERENCE_FACTOR = 0.5;

    public function __construct(
        protected ChannelRepository $channelRepository,
        private readonly ChannelInterestRepository $interests,
    ) {
    }

    /**
     * Prepare the channels a pool of videos can go to and their remaining weekly quota.
     *
     * @param int|null $quotaOverride
     * @param string $uploaderType
     * @param string|int $uploaderId
     * @param Randomizer $randomizer source of the channel draws
     * @return ChannelPoolDto
     */
    public function prepareChannelsAndPool(
        ?int $quotaOverride,
        string $uploaderType,
        string|int $uploaderId,
        Randomizer $randomizer = new Randomizer(),
    ): ChannelPoolDto {
        $teamRepository = app(TeamRepository::class);
        $weeklyAssignmentCounts = $quotaOverride === null
            ? app(AssignmentRepository::class)->countAssignmentsByChannelSince(now()->startOfWeek())
            : collect();
        $channels = $this->channelRepository->getActiveChannels();

        /** @var array<int,int> $quota */
        $quota = $channels
            ->mapWithKeys(fn (Channel $c) => [
                $c->getKey() => max(
                    0,
                    (int)($quotaOverride ?: $c->weekly_quota) - (int)$weeklyAssignmentCounts->get($c->getKey(), 0)
                ),
            ])
            ->all();

        if ($uploaderType === UploaderTypeEnum::TEAM->value) {
            $team = $teamRepository->getTeamByUniqueSlug($uploaderId);

            if ($team) {
                $teamChannels = $this->channelRepository->getTeamAssignedChannels($team);
                $quota = $teamChannels
                    ->mapWithKeys(fn (Channel $channel) => [
                        $channel->getKey() => max(
                            0,
                            (int)$channel->pivot?->quota - (int)$weeklyAssignmentCounts->get($channel->getKey(), 0)
                        ),
                    ])
                    ->all();
                $channels = $teamChannels;
            }
        }

        return new ChannelPoolDto(
            channels: $channels->values(),
            quota: $quota,
            offers: $weeklyAssignmentCounts->all(),
            randomizer: $randomizer,
            interests: $this->interests->forChannels($channels),
        );
    }

    /**
     * Get the channels that should receive a welcome mail.
     *
     * This applies the same selection logic that was previously
     * part of the console command, but isolated as pure business logic.
     *
     * @param string|null $target Channel ID or email address (optional)
     * @param bool $force Include already approved channels
     *
     * @return Collection<Channel>
     */
    public function getEligibleForWelcomeMail(?string $target = null, bool $force = false): Collection
    {
        // Targeted by ID or email
        if ($target) {
            if (is_numeric($target)) {
                $channel = $this->channelRepository->findById((int)$target);
            } else {
                $channel = $this->channelRepository->findByEmail($target);
            }

            return $channel ? collect([$channel]) : collect();
        }

        // Default: only unapproved channels unless force is set
        return $force
            ? $this->channelRepository->getActiveChannels()
            : $this->channelRepository->getPendingApproval();
    }

    /**
     * Perform the actual welcome mail sending.
     *
     * The service layer handles the business logic and error handling,
     * while the repository is purely data access.
     *
     * @param Collection<Channel> $channels
     * @return array<string> List of email addresses that were successfully processed
     */
    public function sendWelcomeMails(Collection $channels): array
    {
        $sent = [];
        $mailService = app()->get(MailService::class);

        foreach ($channels as $channel) {
            try {
                $mailService->sendChannelWelcomeMail($channel);
                $sent[] = $channel->email;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $sent;
    }


    /**
     * Draw the target channel of a group.
     *
     * The channels are drawn anew for every group, see drawOrder(). Channels that never had any
     * video of the group come first. Only when none of them can take the group in this run, a
     * channel whose expired offer may be repeated gets it again. A channel whose interest profile
     * excludes the group is left out and counted in the pool.
     *
     * @param Collection<int,Video> $group
     * @param ChannelPoolDto $pool channels with their remaining places
     * @param array<int,int> $blockedChannelIds
     * @param VideoAssignmentContext $videoContext channels each video already had or may get again
     */
    public function pickTargetChannel(
        Collection $group,
        ChannelPoolDto $pool,
        array $blockedChannelIds,
        VideoAssignmentContext $videoContext,
    ): ?Channel {
        $facts = $videoContext->clipFactsOf($group);
        $accepts = fn (Channel $channel): bool => $this->channelAcceptsGroup(
            $channel,
            $group,
            $pool->quota,
            $blockedChannelIds,
            $videoContext->assignedChannelsByVideo,
        );
        [$excluded, $interested] = $this->drawOrder($pool, $facts)->partition(
            static fn (Channel $channel): bool => $pool->interestOf($channel)->rejects($facts)
        );
        foreach ($excluded->filter($accepts) as $channel) {
            $pool->excluded[$channel->getKey()] = ($pool->excluded[$channel->getKey()] ?? 0) + $group->count();
        }

        [$repeats, $fresh] = $interested->partition(
            fn (Channel $channel): bool => $this->isRepeatFor(
                $group,
                $channel,
                $videoContext->repeatableChannelsByVideo,
            )
        );

        return $fresh->concat($repeats)->first($accepts);
    }

    /**
     * Put the channels in a random order that respects their offers of this week and their weight.
     *
     * Each channel gets the value (offers + random number below 1) * weight, the lowest comes first.
     * Among channels of the same weight the one with fewer offers is always first and only a tie is
     * drawn. A higher weight puts a channel back: with weight 3 it gets about a third of the offers
     * of a channel with weight 1, with 999 practically only what no other channel can take. The
     * number of draws does not depend on quotas, so two runs from the same seed stay comparable.
     * A preferred category halves the value.
     *
     * @param array<int, VideoClipFactsDto> $facts categories and lengths of the group's videos
     * @return Collection<int, Channel>
     */
    private function drawOrder(ChannelPoolDto $pool, array $facts): Collection
    {
        return $pool->channels
            ->map(static fn (Channel $channel): array => [
                'channel' => $channel,
                'position' => (($pool->offers[$channel->getKey()] ?? 0) + $pool->randomizer->nextFloat())
                    * max(1, (int)$channel->weight)
                    * ($pool->interestOf($channel)->prefers($facts) ? self::PREFERENCE_FACTOR : 1),
            ])
            ->sortBy('position')
            ->pluck('channel');
    }

    /**
     * Whether the channel already had a video of the group and could only get it again as a repeat.
     *
     * @param Collection<int,Video> $group
     * @param array<int, Collection<int,int>> $repeatableChannelsByVideo
     */
    public function isRepeatFor(Collection $group, Channel $channel, array $repeatableChannelsByVideo): bool
    {
        return $group->some(
            fn (Video $video): bool => ($repeatableChannelsByVideo[$video->getKey()] ?? collect())
                ->contains($channel->getKey())
        );
    }

    /**
     * Whether a specific channel can take the whole group: enough remaining
     * quota, not blocked, and never previously assigned to any video in the
     * group.
     *
     * @param  Collection<int,Video>  $group
     * @param  array<int,int>  $quota
     * @param  array<int,int>  $blockedChannelIds
     * @param  array<int,Collection<int,int>>  $assignedChannelsByVideo
     */
    public function channelAcceptsGroup(
        Channel $channel,
        Collection $group,
        array $quota,
        array $blockedChannelIds,
        array $assignedChannelsByVideo
    ): bool {
        if (($quota[$channel->getKey()] ?? 0) < $group->count()) {
            return false;
        }

        if (in_array($channel->getKey(), $blockedChannelIds, true)) {
            return false;
        }

        $alreadyAssigned = $group->some(function (Video $v) use ($channel, $assignedChannelsByVideo) {
            $assigned = $assignedChannelsByVideo[$v->getKey()] ?? collect();
            return $assigned->contains($channel->getKey());
        });

        return !$alreadyAssigned;
    }

    /**
     * Return the channel instance from the pool matching $channelId,
     * or null when that channel is not part of the (uploader-/team-specific)
     * pool (paused, out of team scope, deleted).
     *
     * @param  Collection<int,Channel>  $channels
     */
    public function findPooledChannel(Collection $channels, int $channelId): ?Channel
    {
        return $channels->first(fn (Channel $channel) => (int) $channel->getKey() === $channelId);
    }

    /**
     * Create a channel access application for the user.
     *
     * @param ChannelApplicationRequestDto $dto
     * @param User $user
     * @return ChannelApplication
     */
    public function applyForAccess(ChannelApplicationRequestDto $dto, User $user): ChannelApplication
    {
        $data = [
            'user_id' => $user->getKey(),
            'channel_id' => $dto->channelId,
            'note' => $dto->note,
            'status' => ApplicationEnum::PENDING->value,
            'meta' => [
                'tos_accepted' => true,
                'tos_accepted_at' => now()->toDateTimeString(),
            ],
        ];
        if (!$dto->otherChannelRequest && $dto->channelId) {
            $existing = $this->channelRepository->hasPendingApplicationForChannel($user, $dto->channelId);

            if ($existing) {
                throw new \DomainException(__('filament.channel_application.messages.error.already_applied'));
            }

            return $this->channelRepository->createApplication($data);
        }

        $data = array_merge_recursive($data, [
            'meta' => [
                'new_channel' => [
                    'name' => $dto->newChannelName,
                    'creator_name' => $dto->newChannelCreatorName,
                    'email' => $dto->newChannelEmail,
                    'youtube_name' => $dto->newChannelYoutubeName,
                ],
            ],
        ]);

        return $this->channelRepository->createApplication($data);
    }

    /**
     * Create a new channel based on the channel application meta data.
     * @param ChannelApplication $application
     * @return Channel
     */
    public function createNewChannelByChannelApplication(ChannelApplication $application): Channel
    {
        $hasNewChannelRequest = filled($application->meta?->channel['name'] ?? null);
        if (!$hasNewChannelRequest) {
            throw new InvalidArgumentException('No new channel request found in application meta.');
        }

        $meta = $application->meta->channel ?? [];
        $channelName = $meta['name'] ?? '';

        if (empty($channelName)) {
            throw new \DomainException('Channel name cannot be empty.');
        }

        if ($this->existsChannelByName(trim($channelName))) {
            throw new \DomainException('A channel with this name already exists.');
        }

        return $this->channelRepository->createChannel([
            'name' => $meta['name'],
            'creator_name' => $meta['creator_name'] ?? 'Unknown Creator',
            'email' => $meta['email'] ?? '',
            'youtube_name' => $meta['youtube_name'] ?? null,
        ]);
    }

    /**
     * Check if a channel exists by its name.
     * @param string $name
     * @return bool
     */
    public function existsChannelByName(string $name): bool
    {
        $channel = $this->channelRepository->findByName($name);
        return $channel !== null;
    }
}
