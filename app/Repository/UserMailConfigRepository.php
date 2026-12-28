<?php

namespace App\Repository;

use App\Models\User;
use App\Models\UserMailConfig;
use App\Notifications\AbstractUserNotification;

class UserMailConfigRepository
{
    public function getForUser(User $user, string $key, bool $default = true): bool
    {
        $value = UserMailConfig::query()
            ->where('user_id', $user->getKey())
            ->where('key', $key)
            ->value('value');

        return $value !== null ? (bool)$value : $default;
    }

    public function setForUser(User $user, string $key, bool $value): void
    {
        UserMailConfig::updateOrCreate(
            ['user_id' => $user->getKey(), 'key' => $key],
            ['value' => $value]
        );
    }

    public function allForUser(User $user): array
    {
        return UserMailConfig::query()
            ->where('user_id', $user->getKey())
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * Whether the user receives the notification on the channel. The mail preference keeps its
     * original key, so choices made before per-channel preferences existed stay in effect. Without
     * a choice the default of the notification applies.
     *
     * @param User $user
     * @param class-string<AbstractUserNotification> $notificationClass
     * @param string $channel delivery channel, e.g. mail or database
     * @return bool
     */
    public function isChannelAllowed(User $user, string $notificationClass, string $channel): bool
    {
        return $this->isAllowed(
            $user,
            $this->channelKey($notificationClass, $channel),
            $notificationClass::isEnabledByDefault($channel),
        );
    }

    /**
     * @param User $user
     * @param class-string $notificationClass
     * @param string $channel delivery channel, e.g. mail or database
     * @param bool $allowed
     * @return void
     */
    public function setChannelForUser(User $user, string $notificationClass, string $channel, bool $allowed): void
    {
        $this->setForUser($user, $this->channelKey($notificationClass, $channel), $allowed);
    }

    private function channelKey(string $notificationClass, string $channel): string
    {
        return $channel === 'mail' ? $notificationClass : "{$notificationClass}@{$channel}";
    }

    public function isAllowed(User $user, string $notificationClass, bool $default = true): bool
    {
        $value = UserMailConfig::where('user_id', $user->getKey())
            ->where('key', $notificationClass)
            ->value('value');

        return $value === null ? $default : (bool)$value;
    }
}
