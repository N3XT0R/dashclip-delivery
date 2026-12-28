<?php

declare(strict_types=1);

namespace App\Application\Video;

use App\Models\Clip;
use App\Models\User;
use App\Models\Video;
use App\Repository\ClipRepository;
use App\Repository\TeamRepository;
use App\Services\ClipService;
use App\Services\Team\SubmitterNameService;
use App\Services\VideoService;

/**
 * Makes sure a video imported via WebDAV belongs to someone, so it shows up in a video overview
 * and in the distribution even when its CSV line is missing or names nobody we know.
 */
readonly class AssignWebDavUploaderUseCase
{
    public function __construct(
        private ClipRepository $clipRepository,
        private ClipService $clipService,
        private TeamRepository $teamRepository,
        private SubmitterNameService $submitterNames,
        private VideoService $videoService,
    ) {
    }

    /**
     * Assign the clips without a submitter and put the video into the team its submitter works in.
     *
     * A submitter name from the CSV that belongs to an account still decides, and the uploader's own
     * name always means the uploader. In every other case the clip belongs to the uploader; a name
     * that matches no account stays as the credited name. A video that already belongs to someone is
     * left alone, so a repeated import changes nothing.
     *
     * @param Video $video imported video, after its CSV lines were applied
     * @param User $uploader owner of the WebDAV account the archive was uploaded with
     */
    public function handle(Video $video, User $uploader): void
    {
        $clips = $this->clipRepository->getClipsByVideo($video);

        if ($clips->isEmpty()) {
            $clips->push($this->clipRepository->create(['video_id' => $video->getKey()]));
        }

        if ($video->team_id !== null && $clips->every(static fn (Clip $clip): bool => $clip->user_id !== null)) {
            return;
        }

        $clips
            ->filter(static fn (Clip $clip): bool => $clip->user_id === null)
            ->each(fn (Clip $clip) => $this->assignClip($clip, $uploader));

        $this->videoService->assignVideoToOwnTeam($video);
    }

    private function assignClip(Clip $clip, User $uploader): void
    {
        if (trim((string) $clip->submitted_by) === '') {
            $team = $this->teamRepository->getWorkingTeamForUser($uploader);
            $clip->submitted_by = $this->submitterNames->forUpload($uploader, $team);
        } elseif (!$this->isNameOf($uploader, $clip->submitted_by) && $this->clipService->assignUploaderIfPossible($clip)) {
            return;
        }

        $this->clipService->assignUserFromSubmittedBy($clip, $uploader);
    }

    /**
     * Names are not unique, so the uploader's own name must not lead to another account.
     */
    private function isNameOf(User $user, string $name): bool
    {
        $name = mb_strtolower(trim($name));

        return $name === mb_strtolower(trim((string) $user->submitted_name))
            || $name === mb_strtolower(trim($user->name));
    }
}
