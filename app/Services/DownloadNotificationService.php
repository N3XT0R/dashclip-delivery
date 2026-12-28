<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\Notification\DownloadedVideoDto;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\DownloadHistory;
use App\Filament\Standard\Resources\VideoResource;
use App\Models\Download;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Notifications\VideoDownloadedNotification;
use App\Repository\DownloadRepository;
use App\Repository\TeamRepository;
use Illuminate\Support\Collection;

/**
 * Tells submitters which channels downloaded their videos, collected per submitter.
 */
final readonly class DownloadNotificationService
{
    public function __construct(
        private DownloadRepository $downloads,
        private TeamRepository $teams,
    ) {
    }

    /**
     * Send one message per submitter about the downloads nobody was told about yet.
     *
     * Only the first download of an offer is reported; a channel fetching the same file again is no
     * news for the submitter.
     *
     * @return int number of submitters who received a message
     */
    public function notifyPending(): int
    {
        $pending = $this->downloads->pendingSubmitterNotification();
        $firstDownloads = $this->downloads->firstDownloadIds($pending->pluck('assignment_id')->unique()->all());
        $bySubmitter = $pending
            ->filter(static fn (Download $download): bool => $firstDownloads->contains($download->getKey()))
            ->flatMap(fn (Download $download): array => $this->perSubmitter($download))
            ->groupBy(static fn (array $entry): int => $entry['user']->getKey());

        // marked first: a failed message must not repeat the whole batch every few minutes
        $this->downloads->markSubmitterNotified($pending->modelKeys());

        foreach ($bySubmitter as $entries) {
            $this->notify($entries);
        }

        return $bySubmitter->count();
    }

    /**
     * @return list<array{user: User, download: Download}>
     */
    private function perSubmitter(Download $download): array
    {
        return $download->assignment->videoWithTrashed->clipsWithTrashed
            ->pluck('user')
            ->filter()
            ->unique(static fn (User $user): int => $user->getKey())
            ->map(static fn (User $user): array => ['user' => $user, 'download' => $download])
            ->values()
            ->all();
    }

    /**
     * @param Collection<int, array{user: User, download: Download}> $entries downloads of one submitter
     */
    private function notify(Collection $entries): void
    {
        $user = $entries->first()['user'];
        $team = $this->teams->getWorkingTeamForUser($user);

        $user->notify(new VideoDownloadedNotification(
            $entries->map(fn (array $entry): DownloadedVideoDto => $this->describe($entry['download']))->all(),
            $team === null ? null : DownloadHistory::getUrl(panel: PanelEnum::STANDARD->value, tenant: $team),
        ));
    }

    private function describe(Download $download): DownloadedVideoDto
    {
        $video = $download->assignment->videoWithTrashed;

        return new DownloadedVideoDto(
            $video->original_name ?? basename((string) $video->path),
            $download->assignment->channel->name,
            $this->historyUrl($video),
        );
    }

    private function historyUrl(Video $video): ?string
    {
        if ($video->trashed() || !$video->team instanceof Team) {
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
