<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use App\Repository\UserMailConfigRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * A notification whose delivery a user may choose per delivery channel, unless it is required.
 */
abstract class AbstractUserNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Whether the preferences for this notification are offered to the given user.
     * @param User $user
     * @return bool
     */
    public static function isVisibleFor(User $user): bool
    {
        return true;
    }

    /**
     * Whether the user may switch this notification off. Required account and security notices are
     * always delivered on every supported channel.
     */
    public static function isConfigurable(): bool
    {
        return true;
    }

    /**
     * Delivery channels this notification is sent on, before the user's preferences apply.
     *
     * @return list<string>
     */
    public static function supportedChannels(): array
    {
        return ['mail', 'database'];
    }

    /**
     * Whether the notification is delivered on the channel as long as the user made no choice.
     */
    public static function isEnabledByDefault(string $channel): bool
    {
        return true;
    }

    /**
     * @return list<string> the supported channels the user did not switch off
     */
    public function via(mixed $notifiable): array
    {
        $channels = static::supportedChannels();

        if (!$notifiable instanceof User || !static::isConfigurable()) {
            return $channels;
        }

        $preferences = app(UserMailConfigRepository::class);

        return array_values(array_filter(
            $channels,
            static fn (string $channel): bool => $preferences->isChannelAllowed($notifiable, static::class, $channel),
        ));
    }
}
