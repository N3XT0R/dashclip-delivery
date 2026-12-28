<?php

declare(strict_types=1);

namespace App\Application\Video;

use App\Services\Team\SubmitterNameService;
use App\Enum\ProcessingStatusEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\ClipRepository;
use App\Repository\TeamRepository;
use App\Repository\VideoRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

readonly class UploadVideoUseCase
{
    public function __construct(
        private TeamRepository $teamRepository,
        private ClipRepository $clipRepository,
        private VideoRepository $videoRepository,
        private SubmitterNameService $submitterNames,
    ) {
    }

    /**
     * Store the uploaded file on the videos disk, create the video record with
     * its initial clip and queue it for the ingest pipeline.
     *
     * @param Team|null $team owner of the video, the team the user works in when left out
     * @param array<string, mixed> $clip further attributes of the clip
     */
    public function handle(
        UploadedFile $file,
        int $startSec,
        int $endSec,
        User $user,
        ?Team $team = null,
        array $clip = [],
    ): Video {
        $path = $file->store('', 'videos');

        try {
            $team ??= $this->teamRepository->getWorkingTeamForUser($user);
            $video = DB::transaction(function () use ($path, $file, $startSec, $endSec, $user, $team, $clip): Video {
                $video = $this->videoRepository->create([
                    'original_name' => $file->getClientOriginalName(),
                    'ext' => strtoupper($file->getClientOriginalExtension()),
                    'bytes' => Storage::disk('videos')->size($path),
                    'path' => $path,
                    'disk' => 'videos',
                    'processing_status' => ProcessingStatusEnum::Pending,
                    'team_id' => $team?->getKey(),
                ]);

                $this->clipRepository->create([
                    ...$clip,
                    'video_id' => $video->getKey(),
                    'user_id' => $user->getKey(),
                    'submitted_by' => $this->submitterNames->forUpload($user, $team),
                    'start_sec' => $startSec,
                    'end_sec' => $endSec,
                ]);

                return $video;
            });
        } catch (Throwable $e) {
            Storage::disk('videos')->delete($path);

            throw $e;
        }

        VideoQueuedForIngest::dispatch($video, $user);

        return $video;
    }
}
