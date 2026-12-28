<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Application\Video\DeleteVideoUseCase;
use App\Exceptions\Account\AccountDeletionNotAllowedException;
use App\Exceptions\Video\VideoNotDeletableException;
use App\Models\User;
use App\Repository\AccountRepository;
use App\Repository\RoleRepository;
use App\Repository\TeamRepository;
use Illuminate\Support\Facades\DB;

/**
 * Deletes an account at the request of its user.
 *
 * The user row stays as an empty shell: offers, downloads and teams refer to it, and removing it
 * would also remove the proof of what channels received. Everything that points to a person is
 * removed or replaced instead.
 */
final readonly class AccountDeletionService
{
    public function __construct(
        private AccountRepository $accounts,
        private TeamRepository $teams,
        private RoleRepository $roles,
        private DeleteVideoUseCase $deleteVideo,
        private AccountExportFileService $exports,
    ) {
    }

    /**
     * Names of the shared teams that must be handed over or dissolved first.
     *
     * @return list<string>
     */
    public function blockingTeams(User $user): array
    {
        return $this->accounts->ownedTeamsWithOtherMembers($user)->pluck('name')->values()->all();
    }

    /**
     * @throws AccountDeletionNotAllowedException for administrators and owners of a team with other members
     */
    public function delete(User $user): void
    {
        if ($this->roles->canAccessEverything($user)) {
            throw new AccountDeletionNotAllowedException('account.delete.errors.administrator');
        }

        DB::transaction(function () use ($user): void {
            if ($this->blockingTeams($user) !== []) {
                throw new AccountDeletionNotAllowedException('account.delete.errors.teams');
            }

            $this->accounts->adoptVideosWithoutTeam(
                $user,
                $this->teams->getDefaultTeamForUser($user) ?? $this->teams->createOwnTeamForUser($user),
            );
            $this->removeOpenData($user);
            $this->accounts->deletePersonalRecords($user);
            $this->accounts->anonymizeTeams($user);
            $this->accounts->clearMailLog($user);
            $this->accounts->anonymizeUser($user);

            activity('account')->byAnonymous()->withProperties(['user_id' => $user->getKey()])->log('Account deleted');
        });

        $this->exports->deleteAllOf($user);
    }

    /**
     * Remove what could not be removed at once: videos whose offers were still open, and uploads
     * that were still being processed.
     *
     * @return int number of videos deleted now
     */
    public function finishPending(): int
    {
        return $this->accounts->anonymizedUsers()->sum(fn (User $user): int => $this->removeOpenData($user));
    }

    private function removeOpenData(User $user): int
    {
        $deleted = [];
        foreach ($this->accounts->videosOfOwnedTeams($user) as $video) {
            try {
                $this->deleteVideo->handle($video);
                $deleted[] = (int) $video->getKey();
            } catch (VideoNotDeletableException) {
                // open offers run until their deadline, a picked-up video stays with its channel
            }
        }

        $this->accounts->clearDeletedVideos($deleted);
        $this->accounts->detachClips($user);

        return count($deleted);
    }
}
