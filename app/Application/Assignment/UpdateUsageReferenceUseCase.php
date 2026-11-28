<?php

declare(strict_types=1);

namespace App\Application\Assignment;

use App\Application\Channel\GetCurrentChannel;
use App\Exceptions\Assignment\InvalidUsageReferenceException;
use App\Exceptions\Assignment\UsageReferenceNotEditableException;
use App\Models\Assignment;
use App\Models\User;
use App\Services\Assignment\UsageReferenceService;
use App\ValueObjects\UsageReferenceValueObject;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class UpdateUsageReferenceUseCase
{
    public function __construct(private GetCurrentChannel $currentChannel, private UsageReferenceService $service)
    {
    }

    /**
     * Resolve current authority and assignment from the server on every save.
     *
     * @param int $assignmentId Untrusted assignment identity; no client channel or user is accepted.
     * @throws AuthorizationException
     * @throws UsageReferenceNotEditableException
     * @throws InvalidUsageReferenceException
     */
    public function handle(int $assignmentId, ?string $reference, ?string $videoUrl): void
    {
        DB::transaction(function () use ($assignmentId, $reference, $videoUrl): void {
            $user = Auth::user();
            $user = $user instanceof User ? $user->fresh() : null;
            $channel = $user === null ? null : $this->currentChannel->handle($user);
            $assignment = Assignment::query()->lockForUpdate()->find($assignmentId);

            if ($user === null || $channel === null || $assignment === null
                || $assignment->channel_id !== $channel->getKey()) {
                throw new AuthorizationException;
            }

            Gate::forUser($user)->authorize('page.channels.access');
            Gate::forUser($user)->authorize('page.channels.access_for_channel', $channel);

            if (!Assignment::query()->whereKey($assignmentId)->downloaded()->exists()) {
                throw new UsageReferenceNotEditableException('Only downloaded assignments accept usage references.');
            }

            $this->service->save($assignment, new UsageReferenceValueObject($reference, $videoUrl), $user);
        });
    }
}
