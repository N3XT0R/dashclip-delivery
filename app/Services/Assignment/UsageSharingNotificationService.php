<?php

declare(strict_types=1);

namespace App\Services\Assignment;

use App\Enum\PanelEnum;
use App\Filament\Standard\Resources\VideoResource;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Video;
use App\Notifications\UsageReferenceSharedNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the submitters of a video that a channel shared where it used the clip.
 */
final readonly class UsageSharingNotificationService
{
    public function notifySubmitters(Assignment $assignment): void
    {
        $video = $assignment->videoWithTrashed;
        $submitters = $video->clipsWithTrashed()
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter()
            ->unique(static fn (User $user): int => $user->getKey());

        Notification::send($submitters, new UsageReferenceSharedNotification(
            title: $video->original_name ?? basename((string) $video->path),
            channelName: $assignment->channel->name,
            reference: $assignment->usage_reference,
            videoUrl: $assignment->usage_video_url,
            historyUrl: $this->historyUrl($video),
        )->afterCommit());
    }

    private function historyUrl(Video $video): ?string
    {
        if ($video->trashed() || $video->team === null) {
            return null;
        }

        return VideoResource::getUrl(
            'view',
            ['record' => $video],
            panel: PanelEnum::STANDARD->value,
            tenant: $video->team,
        );
    }
}
