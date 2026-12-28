<?php

declare(strict_types=1);

namespace App\Services\Assignment;

use App\Models\Assignment;
use App\Models\User;
use App\ValueObjects\UsageReferenceValueObject;

final readonly class UsageReferenceService
{
    public function __construct(private UsageSharingNotificationService $notifications)
    {
    }

    /**
     * Persist the usage, its visibility and the audit event inside the caller's transaction.
     * The caller supplies a freshly authorized, locked assignment and authenticated causer.
     *
     * An empty usage is never shared. The submitters are told once, when the usage becomes visible
     * to them, and not about later corrections.
     *
     * @param bool $isShared whether the submitters of the video may see the usage
     */
    public function save(
        Assignment $assignment,
        UsageReferenceValueObject $usage,
        User $causer,
        bool $isShared = false,
    ): void {
        $isShared = $isShared && ($usage->reference !== null || $usage->videoUrl !== null);
        $wasShared = $assignment->usage_shared_at !== null;

        if ($assignment->usage_reference === $usage->reference
            && $assignment->usage_video_url === $usage->videoUrl
            && $wasShared === $isShared) {
            return;
        }

        $assignment->usage_reference = $usage->reference;
        $assignment->usage_video_url = $usage->videoUrl;
        $assignment->usage_shared_at = $isShared ? $assignment->usage_shared_at ?? now() : null;
        $assignment->saveOrFail();

        activity('assignments')
            ->causedBy($causer)
            ->performedOn($assignment)
            ->withProperties([
                'assignment_id' => $assignment->getKey(),
                'channel_id' => $assignment->channel_id,
                'usage_updated_at' => now()->toDateTimeString(),
                'is_shared' => $isShared,
            ])
            ->log('Assignment usage reference updated by channel');

        if ($isShared && !$wasShared) {
            $this->notifications->notifySubmitters($assignment);
        }
    }
}
