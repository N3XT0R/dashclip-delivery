<?php

namespace App\Services;

use App\Enum\Offer\OfferReturnReasonEnum;
use App\Enum\StatusEnum;
use App\Exceptions\Video\VideoUnavailableForOfferException;
use App\Models\{Assignment, Batch, Channel, User, Video};
use App\Repository\AssignmentRepository;
use App\Repository\OfferReturnRepository;
use App\Services\Auth\ImpersonationService;
use App\Repository\ClipRepository;
use App\Repository\VideoRepository;
use App\Repository\VideoResubmissionRepository;
use App\ValueObjects\AssignmentRun;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

readonly class AssignmentService
{
    public function __construct(private AssignmentRepository $assignmentRepository)
    {
    }

    /**
     * Retrieve assignments that are ready for offering to a channel.
     */
    public function fetchPending(Batch $batch, Channel $channel): EloquentCollection
    {
        return $this->assignmentRepository->fetchPending($batch, $channel);
    }

    /**
     * @param Batch $batch
     * @param Channel $channel
     * @param Collection $ids
     * @return EloquentCollection<Assignment>
     */
    public function fetchForZip(Batch $batch, Channel $channel, Collection $ids): EloquentCollection
    {
        return $this->assignmentRepository->fetchForZip($batch, $channel, $ids);
    }

    public function fetchPickedUp(Batch $batch, Channel $channel): EloquentCollection
    {
        return $this->assignmentRepository->fetchPickedUp($batch, $channel);
    }

    public function markUnused(Batch $batch, Channel $channel, Collection $ids): bool
    {
        return $this->assignmentRepository->markUnused($batch, $channel, $ids);
    }

    /**
     * Record that a channel downloaded an offer.
     *
     * While an administrator looks at the user area as someone else, nothing is recorded: the
     * download runs through, but the channel keeps its own history.
     * @param Assignment $assignment
     * @param string $ip
     * @param string|null $userAgent
     * @return bool false when nothing was recorded
     */
    public function markDownloaded(Assignment $assignment, string $ip, ?string $userAgent): bool
    {
        if (app(ImpersonationService::class)->isActive()) {
            return false;
        }

        return null !== $this->assignmentRepository->markDownloaded($assignment, $ip, $userAgent);
    }

    /**
     * Prepare an assignment for download and return a temporary URL.
     */
    public function prepareDownload(Assignment $assignment, ?int $ttlDays = null, bool $skipTracking = false): string
    {
        $plain = Str::random(40);
        $expiry = $assignment->getAttribute('expires_at');

        if (false === $skipTracking && $assignment->status === StatusEnum::QUEUED->value) {
            $assignment->status = StatusEnum::NOTIFIED->value;
            $assignment->last_notified_at = now();
        }

        if (false === $skipTracking) {
            $assignment->download_token = hash('sha256', $plain);
            if (null === $expiry) {
                $assignment->setExpiresAt($ttlDays);
                $expiry = $assignment->getAttribute('expires_at');
            }
        }

        $assignment->save();

        return URL::temporarySignedRoute(
            'assignments.download',
            $expiry,
            ['assignment' => $assignment->getKey(), 't' => $plain]
        );
    }

    /**
     * Assign group To Channel Assignment
     * @param Collection<Video> $group
     * @param Channel $channel
     * @param AssignmentRun $run
     * @param bool $viaPreferred
     * @return int
     */
    public function assignGroupToChannel(
        Collection $group,
        Channel $channel,
        AssignmentRun $run,
        bool $viaPreferred = false
    ): int {
        $count = 0;
        $offeredVideoIds = [];
        foreach ($group as $video) {
            try {
                $this->assignmentRepository->createAssignment($video, $channel, $run->batch, $viaPreferred);
            } catch (VideoUnavailableForOfferException) {
                // the submitter deleted the video after this run loaded it
                Log::info('Video skipped in distribution because it was deleted', [
                    'video_id' => $video->getKey(),
                    'channel_id' => $channel->getKey(),
                    'batch_id' => $run->batch->getKey(),
                ]);
                continue;
            }

            $run->recordAssignment($video->getKey(), $channel->getKey());
            $run->decrementQuota($channel->getKey());
            $offeredVideoIds[] = (int) $video->getKey();
            $count++;
        }

        if ($offeredVideoIds !== []) {
            app(VideoResubmissionRepository::class)->markOffered($offeredVideoIds);
        }

        return $count;
    }

    /**
     * Ensure that all videos belonging to a bundle are included whenever one of them is present in the pool.
     * @param Collection<Video> $poolVideos
     * @return Collection<Video>
     */
    public function expandBundles(Collection $poolVideos): Collection
    {
        $clipRepository = app(ClipRepository::class);
        $videoIds = $poolVideos->pluck('id');

        $bundleKeys = $clipRepository->getBundleKeysForVideos($videoIds);
        if ($bundleKeys->isEmpty()) {
            return $poolVideos;
        }

        $bundleVideoIds = $clipRepository->getVideoIdsForBundleKeys($bundleKeys);

        if ($bundleVideoIds->isEmpty()) {
            return $poolVideos;
        }

        $bundleVideos = app(VideoRepository::class)->getVideosByIds($bundleVideoIds);

        return $poolVideos->concat($bundleVideos)->unique('id');
    }

    /**
     * Determine if an assignment can be returned.
     * @param Assignment|null $assignment
     * @return bool
     */
    public function canReturnAssignment(?Assignment $assignment): bool
    {
        if (null === $assignment) {
            return false;
        }

        if ($assignment->expires_at?->isPast()) {
            return false;
        }

        return in_array($assignment->status, StatusEnum::getReturnableStatuses(), true);
    }

    /**
     * Return an assignment and record the return with its optional reason.
     * @param Assignment $assignment
     * @param User|null $user
     * @param OfferReturnReasonEnum|null $reason why the channel returns it, if it said so
     * @return bool
     */
    public function returnAssignment(
        Assignment $assignment,
        ?User $user = null,
        ?OfferReturnReasonEnum $reason = null,
    ): bool {
        if (false === $this->canReturnAssignment($assignment)) {
            return false;
        }

        $assignment->status = StatusEnum::REJECTED->value;

        $result = DB::transaction(function () use ($assignment, $reason): bool {
            $saved = $assignment->save();
            if ($saved) {
                app(OfferReturnRepository::class)->record($assignment, $reason);
            }

            return $saved;
        });
        if ($result) {
            activity('assignments')
                ->causedBy($user)
                ->performedOn($assignment)
                ->withProperties([
                    'assignment_id' => $assignment->getKey(),
                    'channel_id' => $assignment->channel_id,
                    'video_name' => $assignment->videoWithTrashed?->original_name,
                    'returned_at' => now()->toDateTimeString(),
                    'reason' => $reason?->value,
                ])
                ->log('Assignment rejected by channel');
        }

        return $result;
    }

    /**
     * Update the note for an assignment.
     * @param Assignment $assignment
     * @param string|null $note
     * @param User|null $user
     * @return bool
     */
    public function updateNote(Assignment $assignment, ?string $note, ?User $user = null): bool
    {
        $assignment->note = $note;

        $result = $assignment->save();
        if ($result) {
            activity('assignments')
                ->causedBy($user)
                ->performedOn($assignment)
                ->withProperties([
                    'assignment_id' => $assignment->getKey(),
                    'channel_id' => $assignment->channel_id,
                    'video_name' => $assignment->videoWithTrashed?->original_name,
                    'note_updated_at' => now()->toDateTimeString(),
                ])
                ->log('Assignment note updated by channel');
        }

        return $result;
    }
}
