<?php

declare(strict_types=1);

namespace App\Notifications;

use App\DTO\Notification\DownloadedVideoDto;
use App\Mail\AbstractLoggedMail;
use App\Mail\VideoDownloadedMail;
use App\Models\User;
use App\Notifications\Contracts\HasToDatabaseContract;
use App\Notifications\Contracts\HasToMailContract;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells a submitter which channels downloaded their videos, several downloads in one message.
 */
class VideoDownloadedNotification extends AbstractUserNotification implements
    HasToMailContract,
    HasToDatabaseContract
{
    /** Longer lists are cut in the portal notification, the mail names every video. */
    public const int MAX_LISTED = 5;

    /**
     * @param non-empty-list<DownloadedVideoDto> $downloads
     * @param string|null $overviewUrl the submitter's download history
     */
    public function __construct(
        public readonly array $downloads,
        public readonly ?string $overviewUrl,
    ) {
    }

    /** Mails are opt-in, so that a busy week does not fill the mailbox. */
    public static function isEnabledByDefault(string $channel): bool
    {
        return $channel !== 'mail';
    }

    public function toMail(User $notifiable): AbstractLoggedMail
    {
        return new VideoDownloadedMail($notifiable, $this->downloads, $this->overviewUrl)->to($notifiable);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(Model $notifiable): array
    {
        $count = count($this->downloads);
        $url = $count === 1 ? $this->downloads[0]->url : $this->overviewUrl;

        return FilamentNotification::make()
            ->title(trans_choice('notifications.video_downloaded.title', $count, ['count' => $count]))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->body($this->body())
            ->success()
            ->actions($url === null ? [] : [
                Action::make('open')
                    ->label(trans_choice('notifications.video_downloaded.action', $count))
                    ->url($url)
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    private function body(): string
    {
        $lines = array_map(
            static fn (DownloadedVideoDto $download): string => __('notifications.video_downloaded.line', [
                'title' => e($download->title),
                'channel' => e($download->channel),
            ]),
            array_slice($this->downloads, 0, self::MAX_LISTED),
        );
        $hidden = count($this->downloads) - count($lines);

        if ($hidden > 0) {
            $lines[] = trans_choice('notifications.video_downloaded.more', $hidden, ['count' => $hidden]);
        }

        return implode('<br>', $lines);
    }
}
