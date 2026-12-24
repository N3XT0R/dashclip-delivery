<?php

declare(strict_types=1);

namespace App\Notifications;

use App\DTO\Import\InfoCsvProblemDto;
use App\Mail\AbstractLoggedMail;
use App\Mail\WebDavUploadRejectedMail;
use App\Models\User;
use App\Notifications\Contracts\HasToArrayContract;
use App\Notifications\Contracts\HasToDatabaseContract;
use App\Notifications\Contracts\HasToMailContract;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Informs the uploader that a WebDAV archive was rejected because of its info CSV.
 *
 * The uploader has no other way to learn about the rejection, so the mail cannot be switched off.
 */
class WebDavUploadRejectedNotification extends AbstractUserNotification implements
    HasToMailContract,
    HasToDatabaseContract,
    HasToArrayContract
{
    /** A required notice that the user cannot switch off. */
    public static function isConfigurable(): bool
    {
        return false;
    }

    /**
     * @param string $archive file name of the rejected archive
     * @param list<InfoCsvProblemDto> $problems reasons for the rejection
     */
    public function __construct(
        public readonly string $archive,
        public readonly array $problems,
    ) {
    }

    /**
     * Not offered as a mail preference, the mail is always sent.
     * @param User $user
     * @return bool
     */
    public static function isVisibleFor(User $user): bool
    {
        return false;
    }

    public function toMail(User $notifiable): AbstractLoggedMail
    {
        return (new WebDavUploadRejectedMail($notifiable, $this->archive, $this->problems))->to($notifiable);
    }

    public function toDatabase(Model $notifiable): array
    {
        FilamentNotification::make()
            ->title(__('mails.webdav_upload_rejected.notification_title'))
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->body(__('mails.webdav_upload_rejected.notification_body', [
                'archive' => $this->archive,
                'count' => (string)count($this->problems),
            ]))
            ->danger()
            ->sendToDatabase($notifiable);

        return $this->toArray($notifiable);
    }

    /**
     * @return array{archive: string, problems: list<array{file: string, line: int|null, reason: string, parameters: array<string, string>}>}
     */
    public function toArray(Model $notifiable): array
    {
        return [
            'archive' => $this->archive,
            'problems' => array_map(static fn (InfoCsvProblemDto $problem): array => $problem->toArray(), $this->problems),
        ];
    }
}
