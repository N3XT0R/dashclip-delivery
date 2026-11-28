<?php

declare(strict_types=1);

namespace App\Application\Video;

use App\Enum\ProcessingStatusEnum;
use App\Enum\Video\DeliveredVersionEnum;
use App\Exceptions\Video\VersionNotSwitchableException;
use App\Models\User;
use App\Models\Video;
use App\Repository\VideoRepository;
use App\Services\Video\DownloadedChannelNotifier;
use App\Services\Video\PreviewRefresher;
use Illuminate\Support\Facades\DB;

/**
 * Hands out the other file of a video from now on: the untouched original instead of the blurred
 * copy, or the other way round.
 *
 * The previews are made again, because they are cut from the file that gets handed out and would
 * otherwise still show the plates that the chosen version hides. Channels that already downloaded
 * the video are told, since what they hold is no longer what the submitter wants out.
 */
readonly class SwitchDeliveredVersionUseCase
{
    public function __construct(
        private VideoRepository $videoRepository,
        private PreviewRefresher $previews,
        private DownloadedChannelNotifier $notifier,
    ) {
    }

    /**
     * @param Video $video
     * @param User|null $actor who asked for the switch, for the record
     * @return DeliveredVersionEnum the version that is handed out from now on
     * @throws VersionNotSwitchableException when the video has nothing to switch to
     */
    public function handle(Video $video, ?User $actor = null): DeliveredVersionEnum
    {
        $switched = DB::transaction(function () use ($video): DeliveredVersionEnum {
            $current = Video::withTrashed()->whereKey($video->getKey())->lockForUpdate()->firstOrFail();
            $this->guard($current);
            $delivered = $current->getAttribute('delivered_version');
            $switched = $delivered instanceof DeliveredVersionEnum
                ? $delivered->other()
                : DeliveredVersionEnum::ORIGINAL;
            $this->videoRepository->update($current, [
                'path' => $current->getAttribute('source_path'),
                'source_path' => $current->getAttribute('path'),
                'delivered_version' => $switched->value,
                'delivery_revision' => (int) $current->delivery_revision + 1,
                'version_switched_at' => now(),
            ]);

            return $switched;
        });

        $video->refresh();
        $this->previews->refresh($video);
        $this->notifier->tellAbout($video, $switched);

        activity('videos')
            ->causedBy($actor)
            ->performedOn($video)
            ->withProperties([
                'video_id' => $video->getKey(),
                'delivered_version' => $switched->value,
            ])
            ->log('Delivered video version switched');

        return $switched;
    }

    /**
     * @throws VersionNotSwitchableException
     */
    private function guard(Video $video): void
    {
        if (!$video->hasBothVersions()) {
            throw new VersionNotSwitchableException('This video has only one version.');
        }

        if ($video->getAttribute('processing_status') === ProcessingStatusEnum::Deleted) {
            throw new VersionNotSwitchableException('The files of this video were already removed.');
        }
    }
}
