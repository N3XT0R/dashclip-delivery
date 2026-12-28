<?php

declare(strict_types=1);

namespace App\Services;

use App\Enum\Ingest\IngestStepEnum;
use App\Enum\StatusEnum;
use App\Models\Assignment;
use App\Models\Video;
use App\Repository\VideoTimelineRepository;
use App\Services\Ingest\IngestStateService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * @phpstan-type TimelineEvent array{time: ?string, event: string, channel: ?string, round: ?int, usage?: UsageDetails}
 * @phpstan-type UsageDetails array{reference: ?string, videoUrl: ?string}
 */
final readonly class VideoTimelineService
{
    public function __construct(
        private VideoTimelineRepository $repository,
        private IngestStateService $ingest,
    ) {
    }

    /**
     * Present the submitter's recorded milestones, newest first, followed by undated offers and outcomes.
     *
     * @return list<TimelineEvent>
     */
    public function history(Video $video): array
    {
        $events = [
            $this->event($video->created_at, __('video_timeline.upload')),
            ...$this->processingEvents($video),
        ];
        foreach ($this->repository->assignments($video) as $assignment) {
            array_push($events, ...$this->offerEvents($assignment));
        }

        $resubmission = $video->resubmission;
        if ($resubmission !== null) {
            $events[] = $this->event($resubmission->finished_at, __('status.distribution_status.finished'));
            $events[] = $this->event($resubmission->created_at, __('video_timeline.resubmitted'));
        }
        if ($video->trashed()) {
            $events[] = $this->event($video->deleted_at, __('status.distribution_status.finished'));
        }

        return collect($events)->reverse()->sortByDesc('time')->values()->all();
    }

    /**
     * @return list<TimelineEvent>
     */
    private function processingEvents(Video $video): array
    {
        $events = [];
        $steps = $this->ingest->getStoredSteps($video);

        foreach (IngestStepEnum::order() as $step) {
            $data = $steps[$step->value] ?? [];
            $status = $data['status'] ?? null;
            $finished = $data['finished_at'] ?? null;
            if (!in_array($status, ['completed', 'failed'], true)
                || !is_string($finished) || !Carbon::hasFormat($finished, 'Y-m-d H:i:s')) {
                continue;
            }

            $time = Carbon::createFromFormat('Y-m-d H:i:s', $finished);
            if ($time->toDateTimeString() === $finished) {
                $events[] = $this->event($time, __('video_timeline.' . $step->value . '.' . $status));
            }
        }

        return $events;
    }

    /**
     * Reopened offers reuse the first row. Only a logged round change dates a subsequent offer.
     *
     * @return array{array<int, ?CarbonInterface>, array<int, ?CarbonInterface>, ?CarbonInterface}
     */
    private function recordedTimes(Assignment $assignment): array
    {
        $offers = [1 => $assignment->created_at];
        $expired = [];
        $returned = null;

        foreach ($assignment->activities as $activity) {
            $attributes = $activity->properties->get('attributes');
            $old = $activity->properties->get('old');
            $round = (int)($attributes['offer_round'] ?? 1);
            $status = $attributes['status'] ?? null;

            if ($round > 1 && $round > (int)($old['offer_round'] ?? $round)) {
                $offers[$round] = $activity->created_at;
            }
            if ($status === ($old['status'] ?? null)) {
                continue;
            }
            if ($status === StatusEnum::EXPIRED->value) {
                $expired[$round] = $activity->created_at;
            }
            if ($status === StatusEnum::REJECTED->value) {
                $returned = $activity->created_at;
            }
        }

        return [$offers, $expired, $returned];
    }

    /**
     * @return list<TimelineEvent>
     */
    private function offerEvents(Assignment $assignment): array
    {
        [$offers, $expired, $returned] = $this->recordedTimes($assignment);
        $current = $assignment->offer_round;
        $offers[$current] ??= null;
        $deadline = $assignment->expires_at;
        $elapsed = $deadline?->lessThanOrEqualTo(now());
        if ($assignment->status === StatusEnum::EXPIRED->value
            || ($elapsed && in_array($assignment->status, StatusEnum::getReadyStatus(), true))) {
            $expired[$current] ??= $elapsed ? $deadline : null;
        }

        $events = [];
        $channel = $assignment->channel?->name;
        $rounds = array_keys($offers + $expired);
        sort($rounds);
        foreach ($rounds as $round) {
            if (array_key_exists($round, $offers)) {
                $events[] = $this->event($offers[$round], __('video_timeline.offer'), $channel, $round);
            }
            if (array_key_exists($round, $expired)) {
                $events[] = $this->event($expired[$round], __('video_timeline.expired'), $channel, $round);
            }
        }
        foreach ($assignment->downloads as $download) {
            $events[] = $this->event($download->downloaded_at, __('video_timeline.download'), $channel, $current);
        }
        if ($assignment->usage_shared_at !== null) {
            $events[] = [
                ...$this->event($assignment->usage_shared_at, __('video_timeline.used'), $channel, $current),
                'usage' => [
                    'reference' => $assignment->usage_reference,
                    'videoUrl' => $assignment->usage_video_url,
                ],
            ];
        }
        if ($assignment->status === StatusEnum::REJECTED->value) {
            $events[] = $this->event($returned, __('video_timeline.returned'), $channel, $current);
        }

        return $events;
    }

    /**
     * @return TimelineEvent
     */
    private function event(
        ?CarbonInterface $time,
        string $event,
        ?string $channel = null,
        ?int $round = null,
    ): array {
        return ['time' => $time?->toDateTimeString(), 'event' => $event, 'channel' => $channel, 'round' => $round];
    }
}
