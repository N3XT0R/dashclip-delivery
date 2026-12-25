<?php

declare(strict_types=1);

namespace App\Services\Assignment;

use App\Models\Assignment;
use App\Models\User;
use App\ValueObjects\UsageReferenceValueObject;

final readonly class UsageReferenceService
{
    /**
     * Persist both values and their audit event inside the caller's transaction.
     * The caller supplies a freshly authorized, locked assignment and authenticated causer.
     */
    public function save(Assignment $assignment, UsageReferenceValueObject $usage, User $causer): void
    {
        if ($assignment->usage_reference === $usage->reference && $assignment->usage_video_url === $usage->videoUrl) {
            return;
        }

        $assignment->usage_reference = $usage->reference;
        $assignment->usage_video_url = $usage->videoUrl;
        $assignment->saveOrFail();

        activity('assignments')
            ->causedBy($causer)
            ->performedOn($assignment)
            ->withProperties([
                'assignment_id' => $assignment->getKey(),
                'channel_id' => $assignment->channel_id,
                'usage_updated_at' => now()->toDateTimeString(),
            ])
            ->log('Assignment usage reference updated by channel');
    }
}
