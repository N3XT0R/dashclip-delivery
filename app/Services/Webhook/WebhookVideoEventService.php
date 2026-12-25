<?php

declare(strict_types=1);

namespace App\Services\Webhook;

use App\Enum\Webhook\WebhookEventEnum;
use App\Models\Download;
use App\Models\Video;

/**
 * Describes what happened to a team's video and hands it to the publisher. Only data the team can
 * already see in its own area goes into a payload.
 */
readonly class WebhookVideoEventService
{
    public function __construct(private WebhookPublisher $publisher)
    {
    }

    public function uploadCompleted(Video $video): void
    {
        $this->publisher->publish($this->teamOf($video), WebhookEventEnum::UPLOAD_COMPLETED, [
            'video' => $this->describe($video),
        ]);
    }

    /**
     * @param Video $video the video whose processing status changed
     * @param string|null $previousStatus the status before the change
     * @return void
     */
    public function processingStatusChanged(Video $video, ?string $previousStatus): void
    {
        $this->publisher->publish($this->teamOf($video), WebhookEventEnum::PROCESSING_STATUS_CHANGED, [
            'video' => $this->describe($video),
            'previous_status' => $previousStatus,
        ]);
    }

    public function downloaded(Download $download): void
    {
        // the foreign keys guarantee the offer and its video, deleted or not
        $assignment = $download->assignment()->with(['videoWithTrashed', 'channel'])->firstOrFail();
        $video = $assignment->videoWithTrashed;

        $this->publisher->publish($this->teamOf($video), WebhookEventEnum::DOWNLOADED, [
            'video' => $this->describe($video),
            'channel' => ['name' => $assignment->channel->name],
            'downloaded_at' => $download->downloaded_at?->toIso8601String(),
        ]);
    }

    private function teamOf(Video $video): ?int
    {
        $teamId = $video->getAttribute('team_id');

        return $teamId === null ? null : (int) $teamId;
    }

    /**
     * @return array{id: int, original_name: string|null, processing_status: string|null}
     */
    private function describe(Video $video): array
    {
        return [
            'id' => (int) $video->getKey(),
            'original_name' => $video->original_name,
            'processing_status' => $video->processing_status?->value,
        ];
    }
}
