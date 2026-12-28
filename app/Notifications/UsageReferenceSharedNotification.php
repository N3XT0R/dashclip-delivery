<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\AbstractLoggedMail;
use App\Mail\UsageReferenceSharedMail;
use App\Models\User;
use App\Notifications\Contracts\HasToDatabaseContract;
use App\Notifications\Contracts\HasToMailContract;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells a submitter where a channel used their video.
 */
class UsageReferenceSharedNotification extends AbstractUserNotification implements
    HasToMailContract,
    HasToDatabaseContract
{
    /**
     * @param string $title name of the video as the submitter knows it
     * @param string $channelName
     * @param string|null $reference the channel's note on the usage, for example an episode
     * @param string|null $videoUrl HTTPS address of the published video
     * @param string|null $historyUrl video history, null when the submitter cannot open it
     */
    public function __construct(
        public readonly string $title,
        public readonly string $channelName,
        public readonly ?string $reference,
        public readonly ?string $videoUrl,
        public readonly ?string $historyUrl,
    ) {
    }

    public function toMail(User $notifiable): AbstractLoggedMail
    {
        return new UsageReferenceSharedMail($notifiable, $this)->to($notifiable);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(Model $notifiable): array
    {
        $body = __('notifications.usage_shared.body', [
            'title' => e($this->title),
            'channel' => e($this->channelName),
        ]);

        if ($this->reference !== null) {
            $body .= '<br>' . e($this->reference);
        }

        return FilamentNotification::make()
            ->title(__('notifications.usage_shared.title'))
            ->icon(Heroicon::OutlinedFilm)
            ->body($body)
            ->success()
            ->actions($this->historyUrl === null ? [] : [
                Action::make('open')
                    ->label(__('notifications.usage_shared.action'))
                    ->url($this->historyUrl)
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}
