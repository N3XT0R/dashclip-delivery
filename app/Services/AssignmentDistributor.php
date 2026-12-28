<?php

declare(strict_types=1);

namespace App\Services;

use App\Constants\Config\DefaultConfigEntry;
use App\DTO\ChannelPoolDto;
use App\DTO\UploaderPoolInfo;
use App\Enum\BatchTypeEnum;
use App\Enum\UploaderTypeEnum;
use App\Facades\Cfg;
use App\Models\Batch;
use App\Models\Video;
use App\Repository\AssignmentRepository;
use App\Repository\ChannelInterestRepository;
use App\Repository\ChannelVideoBlockRepository;
use App\Repository\ClipRepository;
use App\Repository\VideoRepository;
use App\Repository\VideoWaitRepository;
use App\ValueObjects\AssignmentRun;
use App\ValueObjects\DistributionRunResult;
use App\ValueObjects\VideoAssignmentContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Random\Randomizer;
use RuntimeException;

/**
 * Service to distribute videos across channels based on quotas, weights, and blocks.
 * @todo refactor to smaller services?
 */
readonly class AssignmentDistributor
{
    private const int DEFAULT_ROUNDS = 2;

    public function __construct(
        private AssignmentRepository $assignmentRepository,
        private AssignmentService $assignmentService,
        private ChannelVideoBlockRepository $channelVideoBlockRepository,
        private BatchService $batchService
    ) {
    }

    /**
     * Distribute new and requeueable videos across channels.
     *
     * @param int|null $quotaOverride optional quota per channel
     * @param Randomizer $randomizer source of the channel draws, seeded to repeat a run
     * @return array{assigned:int, skipped:int, deferred:int, waiting:int, failed:int}
     */
    public function distribute(?int $quotaOverride = null, Randomizer $randomizer = new Randomizer()): array
    {
        $batchService = $this->batchService;
        $assignmentRepo = $this->assignmentRepository;
        $assignmentService = $this->assignmentService;
        $channelVideoBlockRepository = $this->channelVideoBlockRepository;


        $batch = $batchService->startBatch(BatchTypeEnum::ASSIGN);
        // 1) Kandidaten einsammeln (neu, unzugewiesen, requeue)
        $poolVideos = $batchService->collectVideosForAssign();

        $videoRepo = app(VideoRepository::class);
        $uploaderPools = $videoRepo->partitionByTeamOrUploader($poolVideos);

        $total = new DistributionRunResult();
        $totalFailed = 0;
        $places = [];
        $profiles = [];

        /** @var UploaderPoolInfo $uploaderPool */
        foreach ($uploaderPools as $uploaderPool) {
            // 2) Bundles vollständig machen
            /**
             * @var Collection<Video> $videosOfUploader
             */
            $videosOfUploader = $assignmentService->expandBundles($uploaderPool->videos)->values();

            $uploaderType = $uploaderPool->type;
            $uploaderId = $uploaderPool->id;
            $teamId = $uploaderType === UploaderTypeEnum::TEAM->value ? $uploaderPool->videos->first()->team_id : 0;
            $places[$teamId] ??= [];

            // 3) Kanäle + Quotas
            try {
                $channelPoolDto = $this->prepareChannelsOrAbort(
                    $quotaOverride,
                    $batch,
                    $uploaderType,
                    $uploaderId,
                    $randomizer,
                );

                $places[$teamId] = DistributionReportService::availablePlaces(
                    $places[$teamId],
                    $channelPoolDto->quota,
                    $quotaOverride !== null,
                );

                // 4) Gruppenbildung (Videos, die zu einem Bundle gehören, bleiben zusammen)
                $groups = $this->buildGroups($videosOfUploader);

                // 5) Preloads zur Minimierung von N+1
                $videoContext = new VideoAssignmentContext(
                    blockedByVideo: $channelVideoBlockRepository->preloadActiveBlocks($videosOfUploader),
                    assignedChannelsByVideo: $assignmentRepo->preloadBlockedChannels(
                        $videosOfUploader,
                        $this->configuredRounds(),
                    ),
                    preferredChannelIdByVideo: app(PreferredChannelService::class)
                        ->preloadForVideos($videosOfUploader),
                    repeatableChannelsByVideo: $assignmentRepo->preloadRepeatableChannels(
                        $videosOfUploader,
                        $this->configuredRounds(),
                    ),
                    clipFactsByVideo: app(ChannelInterestRepository::class)
                        ->clipFacts($videosOfUploader->pluck('id')),
                );

                // 6) ValueObject
                $run = new AssignmentRun(
                    groups: $groups,
                    channelPool: $channelPoolDto,
                    videoContext: $videoContext,
                    batch: $batch,
                );

                // 7) Verteilung
                $total = $total->plus($this->assignGroups($run));
                $profiles[$teamId] = DistributionReportService::addProfileEffects(
                    $profiles[$teamId] ?? [],
                    $channelPoolDto,
                );
            } catch (\Throwable $e) {
                $totalFailed += $videosOfUploader->count();
                $this->recordWaitReasons(['failed' => $videosOfUploader->pluck('id')->all()]);
                Log::warning(
                    'Error during distribution for uploader {type}#{id}: {message}',
                    [
                        'type' => $uploaderType,
                        'id' => $uploaderId,
                        'message' => $e->getMessage(),
                    ]
                );
            }
        }

        $total = $total->withFailed($totalFailed);
        $batchService->finishAssignBatch($batch, $total);
        rescue(static fn () => app(DistributionReportService::class)->record($batch, $places, $profiles));

        return $total->toArray();
    }


    /**
     * How often a channel may be offered the same video, from the administration settings.
     * @return int
     */
    private function configuredRounds(): int
    {
        return max(1, (int)Cfg::get(DefaultConfigEntry::DISTRIBUTION_ROUNDS, 'default', self::DEFAULT_ROUNDS, true));
    }

    public function calculateBlockedChannels(Collection $group, $blockedByVideo): array
    {
        return $group
            ->flatMap(fn (Video $video) => $blockedByVideo[$video->getKey()] ?? collect())
            ->unique()
            ->all();
    }

    public function prepareChannelsOrAbort(
        ?int $quotaOverride,
        Batch $batch,
        string $uploaderType,
        string|int $uploaderId,
        Randomizer $randomizer = new Randomizer(),
    ): ChannelPoolDto {
        $channelService = app(ChannelService::class);
        $channelPoolDto = $channelService->prepareChannelsAndPool(
            $quotaOverride,
            $uploaderType,
            $uploaderId,
            $randomizer,
        );

        if ($channelPoolDto->channels->isEmpty()) {
            $this->batchService->finishAssignBatch($batch, new DistributionRunResult());
            throw new RuntimeException('Keine Kanäle konfiguriert.');
        }

        return $channelPoolDto;
    }

    /**
     * Distribute every group of a run, tallying assigned/skipped/deferred/waiting videos.
     *
     * Once the last place is taken the run stops. The videos of the groups it did not get to are
     * counted as waiting, so the size of the backlog is visible instead of silently disappearing.
     *
     * @return DistributionRunResult
     */
    public function assignGroups(AssignmentRun $run): DistributionRunResult
    {
        $assigned = 0;
        $skipped = 0;
        $deferred = 0;
        $waiting = 0;
        $placesLeft = true;
        $idsByOutcome = [];

        foreach ($run->groups as $group) {
            if (!$placesLeft) {
                $waiting += $group->count();
                foreach ($group as $video) {
                    $idsByOutcome['waiting'][] = $video->getKey();
                }
                continue;
            }

            $blockedChannelIds = $this->calculateBlockedChannels($group, $run->videoContext->blockedByVideo);

            $outcome = $this->placeGroup($group, $blockedChannelIds, $run);
            foreach ($group as $video) {
                $idsByOutcome[$outcome][] = $video->getKey();
            }

            match ($outcome) {
                'assigned' => $assigned += $group->count(),
                'deferred' => $deferred += $group->count(),
                default => $skipped += $group->count(),
            };

            if ($outcome === 'assigned' && $run->quotasUsedUp()) {
                $placesLeft = false;
            }
        }

        $this->recordWaitReasons($idsByOutcome);

        return new DistributionRunResult(
            assigned: $assigned,
            skipped: $skipped,
            deferred: $deferred,
            waiting: $waiting,
        );
    }

    /**
     * A failed status update must not turn successful offers into a failed distribution.
     *
     * @param array<string, list<int>> $idsByOutcome
     */
    private function recordWaitReasons(array $idsByOutcome): void
    {
        rescue(static fn () => app(VideoWaitRepository::class)->record($idsByOutcome));
    }

    /**
     * Decide where a single group goes: its preferred channel when that channel
     * is usable, otherwise the weighted draw.
     *
     * @param Collection<int,Video> $group
     * @param array<int,int> $blockedChannelIds
     * @return 'assigned'|'deferred'|'skipped'
     */
    private function placeGroup(Collection $group, array $blockedChannelIds, AssignmentRun $run): string
    {
        $preferredChannelId = app(PreferredChannelService::class)
            ->resolveForGroup($group, $run->videoContext->preferredChannelIdByVideo);

        if ($preferredChannelId !== null) {
            $preferredOutcome = $this->assignToPreferredChannel($group, $preferredChannelId, $blockedChannelIds, $run);

            if ($preferredOutcome !== 'fallthrough') {
                return $preferredOutcome;
            }
        }

        return $this->assignViaAlgorithm($group, $blockedChannelIds, $run);
    }

    /**
     * Place a group through the weighted channel draw.
     *
     * @param Collection<int,Video> $group
     * @param array<int,int> $blockedChannelIds
     * @return 'assigned'|'skipped'
     */
    private function assignViaAlgorithm(Collection $group, array $blockedChannelIds, AssignmentRun $run): string
    {
        $channel = app(ChannelService::class)->pickTargetChannel(
            $group,
            $run->channelPool,
            $blockedChannelIds,
            $run->videoContext,
        );

        // Defensive fallback: pickTargetChannel returns null only in rare
        // races (e.g. a channel removed between pool build and pickup).
        // Not deterministically testable; covered by integration behaviour.
        if (!$channel) {
            return 'skipped';
        }

        $offered = $this->assignmentService->assignGroupToChannel($group, $channel, $run);
        $pool = $run->channelPool;
        if ($pool->interestOf($channel)->prefers($run->videoContext->clipFactsOf($group))) {
            $pool->matched[$channel->getKey()] = ($pool->matched[$channel->getKey()] ?? 0) + $offered;
        }

        return 'assigned';
    }

    /**
     * Try to place a group on its wished channel.
     *
     * @param Collection<int,Video> $group
     * @param array<int,int> $blockedChannelIds
     * @return 'assigned'|'deferred'|'fallthrough'
     *   - 'assigned'    the group was assigned to the wished channel
     *   - 'deferred'    the wished channel is valid but cannot take the group
     *                   right now (quota/block) — retry next run
     *   - 'fallthrough' the wished channel is not usable at all (not in pool
     *                   or its interest profile excludes the group)
     *                   or the wish is already (partially) fulfilled — use the algorithm
     */
    private function assignToPreferredChannel(
        Collection $group,
        int $preferredChannelId,
        array $blockedChannelIds,
        AssignmentRun $run
    ): string {
        $channelService = app(ChannelService::class);
        $channel = $channelService->findPooledChannel($run->channelPool->channels, $preferredChannelId);

        if (
            $channel === null
            || $run->channelPool->interestOf($channel)->rejects($run->videoContext->clipFactsOf($group))
        ) {
            return 'fallthrough';
        }

        // Any video in the group already sat on the wished channel → the wish
        // is fulfilled or unfulfillable as an atomic group; fall through to the
        // draw rather than deferring forever (channelAcceptsGroup would
        // reject the group on the "already assigned" rule every run). A repeat
        // of an expired offer is left to the draw as well, so channels
        // that never had the video still come first.
        $anyAlreadyOnPreferred = $group->some(function ($video) use ($preferredChannelId, $run) {
            $assigned = $run->videoContext->assignedChannelsByVideo[$video->getKey()] ?? collect();
            return $assigned->contains($preferredChannelId);
        }) || $channelService->isRepeatFor($group, $channel, $run->videoContext->repeatableChannelsByVideo);
        if ($anyAlreadyOnPreferred) {
            return 'fallthrough';
        }

        $accepts = $channelService->channelAcceptsGroup(
            $channel,
            $group,
            $run->channelPool->quota,
            $blockedChannelIds,
            $run->videoContext->assignedChannelsByVideo
        );

        if (!$accepts) {
            Log::warning(
                'Group {videos} deferred: preferred channel {channel} cannot take it this run (quota/block)',
                [
                    'videos' => $group->map(fn (Video $v) => (int) $v->getKey())->all(),
                    'channel' => $preferredChannelId,
                ]
            );

            return 'deferred';
        }

        $this->assignmentService->assignGroupToChannel($group, $channel, $run, viaPreferred: true);

        return 'assigned';
    }


    /**
     * @param Collection<Video> $poolVideos
     * @return Collection
     */
    public function buildGroups(Collection $poolVideos): Collection
    {
        $clipRepository = app(ClipRepository::class);
        $videoRepository = app(VideoRepository::class);
        $groups = collect();

        $bundleMap = $clipRepository->getBundleVideoMap($poolVideos->pluck('id'));

        $handled = [];
        foreach ($poolVideos as $video) {
            if (array_key_exists($video->getKey(), $handled)) {
                continue;
            }

            $bundleIds = $bundleMap->first(fn (Collection $ids) => $ids->contains($video->getKey()));

            if ($bundleIds) {
                $group = $videoRepository->getVideosByIdsFromPool($poolVideos, $bundleIds);
                foreach ($bundleIds as $id) {
                    $handled[$id] = true;
                }
            } else {
                $group = collect([$video]);
                $handled[$video->getKey()] = true;
            }

            $groups->push($group);
        }

        return $groups;
    }

}
