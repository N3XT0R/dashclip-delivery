<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\AbstractLoggedMail;
use App\Mail\OffersExpiringMail;
use App\Models\User;
use App\Notifications\Contracts\HasToDatabaseContract;
use App\Notifications\Contracts\HasToMailContract;
use App\Repository\ChannelRepository;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Reminds a channel operator of offers that end soon.
 */
class OffersExpiringNotification extends AbstractUserNotification implements
    HasToMailContract,
    HasToDatabaseContract
{
    /**
     * @param string $channelName
     * @param int $count offers ending soon, including the ones on the watchlist
     * @param int $hours how far ahead the reminder looks
     * @param list<string> $watchlist video names of the ending offers on the channel's watchlist
     * @param string|null $url the offers, filtered to the ones ending soon
     */
    public function __construct(
        public readonly string $channelName,
        public readonly int $count,
        public readonly int $hours,
        public readonly array $watchlist,
        public readonly ?string $url,
    ) {
    }

    /** Only channel operators receive offers, so only they get to choose. */
    public static function isVisibleFor(User $user): bool
    {
        return app(ChannelRepository::class)->hasUserAccessToAnyChannel($user);
    }

    public function toMail(User $notifiable): AbstractLoggedMail
    {
        return new OffersExpiringMail($notifiable, $this)->to($notifiable);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(Model $notifiable): array
    {
        $body = trans_choice('notifications.offers_expiring.body', $this->count, [
            'count' => $this->count,
            'channel' => e($this->channelName),
            'hours' => $this->hours,
        ]);

        if ($this->watchlist !== []) {
            $body .= '<br><strong>' . __('notifications.offers_expiring.watchlist') . '</strong> '
                . e(implode(', ', $this->watchlist));
        }

        return FilamentNotification::make()
            ->title(__('notifications.offers_expiring.title'))
            ->icon(Heroicon::OutlinedClock)
            ->body($body)
            ->warning()
            ->actions($this->url === null ? [] : [
                Action::make('open')
                    ->label(__('notifications.offers_expiring.action'))
                    ->url($this->url)
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}
