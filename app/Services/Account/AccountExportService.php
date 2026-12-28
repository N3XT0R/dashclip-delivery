<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Exceptions\Zip\ZipBuildException;
use App\Models\Assignment;
use App\Models\Clip;
use App\Models\Download;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\AccountRepository;
use App\Services\VideoTimelineService;
use Carbon\CarbonInterface;
use ZipArchive;

/**
 * Collects what is stored about a user in one ZIP: everything as JSON, and videos, offers and
 * downloads additionally as CSV tables. Data of other people, such as the address a channel
 * downloaded from, is left out.
 */
final readonly class AccountExportService
{
    public function __construct(
        private AccountRepository $accounts,
        private VideoTimelineService $timeline,
        private AccountExportFileService $files,
    ) {
    }

    /**
     * @return string file name of the finished export
     * @throws ZipBuildException when the archive cannot be written
     */
    public function build(User $user): string
    {
        $videos = $this->accounts->submittedVideos($user)->map($this->video(...))->values()->all();
        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => $this->account($user),
            'teams' => $user->teams()->get()->map(static fn (Team $team): array => [
                'name' => $team->name,
                'role' => $team->owner_id === $user->getKey() ? 'owner' : 'member',
            ])->all(),
            'channels' => $user->channels()->pluck('name')->all(),
            'channel_applications' => $user->channelApplications()
                ->get(['channel_id', 'status', 'note', 'meta', 'created_at'])->toArray(),
            'videos' => $videos,
        ];

        $file = $this->files->newFile();
        $zip = new ZipArchive();
        // a warning would hide the reason behind a generic error, the return value is checked instead
        if (@$zip->open($this->files->absolutePath($user, $file), ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new ZipBuildException('The data export could not be written.');
        }
        $zip->addFromString('account.json', json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
        foreach ($this->tables($videos) as $name => $rows) {
            $zip->addFromString($name . '.csv', $this->csv($rows));
        }
        $zip->close();

        return $file;
    }

    /**
     * @return array<string, mixed>
     */
    private function account(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'submitted_name' => $user->submitted_name,
            'email' => $user->email,
            'locale' => $user->locale,
            'created_at' => $this->time($user->created_at),
            'email_verified_at' => $this->time($user->email_verified_at),
            'terms_accepted_at' => $this->time($user->terms_accepted_at),
            'last_login_at' => $this->time($user->last_login_at),
            'last_activity_at' => $this->time($user->last_activity_at),
            'passkeys' => $user->passkeys()->pluck('name')->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function video(Video $video): array
    {
        return [
            'id' => $video->getKey(),
            'file_name' => $video->original_name,
            'size_bytes' => $video->bytes,
            'sha256' => $video->hash,
            'team' => $video->team?->name,
            'uploaded_at' => $this->time($video->created_at),
            'deleted_at' => $this->time($video->deleted_at),
            'clips' => $video->clipsWithTrashed->map(static fn (Clip $clip): array => [
                'start_seconds' => $clip->start_sec,
                'end_seconds' => $clip->end_sec,
                'description' => $clip->note,
                'camera' => $clip->role,
                'bundle' => $clip->bundle_key,
                'submitted_by' => $clip->submitted_by,
                'preferred_channel' => $clip->preferredChannel?->name,
            ])->values()->all(),
            'offers' => $video->assignments->map(fn (Assignment $offer): array => [
                'channel' => $offer->channel?->name,
                'status' => $offer->status,
                'offered_at' => $this->time($offer->created_at),
                'expires_at' => $this->time($offer->expires_at),
                'downloaded_at' => $offer->downloads
                    ->map(fn (Download $download): ?string => $this->time($download->downloaded_at))
                    ->all(),
            ])->all(),
            'history' => $this->timeline->history($video),
        ];
    }

    /**
     * @param list<array<string, mixed>> $videos
     * @return array<string, list<list<mixed>>> rows by table, the header first
     */
    private function tables(array $videos): array
    {
        $tables = [
            'videos' => [['video_id', 'file_name', 'uploaded_at', 'deleted_at', 'start_seconds', 'end_seconds',
                'description', 'camera', 'preferred_channel']],
            'offers' => [['video_id', 'channel', 'status', 'offered_at', 'expires_at']],
            'downloads' => [['video_id', 'channel', 'downloaded_at']],
        ];

        foreach ($videos as $video) {
            foreach ($video['clips'] as $clip) {
                $tables['videos'][] = [$video['id'], $video['file_name'], $video['uploaded_at'], $video['deleted_at'],
                    $clip['start_seconds'], $clip['end_seconds'], $clip['description'], $clip['camera'],
                    $clip['preferred_channel']];
            }
            foreach ($video['offers'] as $offer) {
                $tables['offers'][] = [$video['id'], $offer['channel'], $offer['status'], $offer['offered_at'],
                    $offer['expires_at']];
                foreach ($offer['downloaded_at'] as $downloadedAt) {
                    $tables['downloads'][] = [$video['id'], $offer['channel'], $downloadedAt];
                }
            }
        }

        return $tables;
    }

    /**
     * @param list<list<mixed>> $rows
     */
    private function csv(array $rows): string
    {
        $stream = fopen('php://temp', 'r+b');
        foreach ($rows as $row) {
            fputcsv($stream, array_map($this->cell(...), $row), escape: '');
        }

        return (string) stream_get_contents($stream, offset: 0);
    }

    /** A leading apostrophe keeps spreadsheets from running a text as a formula. */
    private function cell(mixed $value): string
    {
        $text = (string) $value;

        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'" . $text : $text;
    }

    private function time(?CarbonInterface $time): ?string
    {
        return $time?->toIso8601String();
    }
}
