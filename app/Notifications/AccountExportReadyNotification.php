<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\AbstractLoggedMail;
use App\Mail\AccountExportReadyMail;
use App\Models\User;
use App\Notifications\Contracts\HasToDatabaseContract;
use App\Notifications\Contracts\HasToMailContract;
use App\Services\Account\AccountExportFileService;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Sends the link of a data export its user asked for.
 */
class AccountExportReadyNotification extends AbstractUserNotification implements
    HasToMailContract,
    HasToDatabaseContract
{
    public function __construct(public readonly string $url)
    {
    }

    /** The user asked for exactly this message, so it cannot be switched off. */
    public static function isConfigurable(): bool
    {
        return false;
    }

    public function toMail(User $notifiable): AbstractLoggedMail
    {
        return new AccountExportReadyMail($notifiable, $this->url)->to($notifiable);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(Model $notifiable): array
    {
        return FilamentNotification::make()
            ->title(__('account.export.ready.title'))
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->body(__('account.export.ready.body', ['hours' => AccountExportFileService::LIFETIME_HOURS]))
            ->success()
            ->actions([
                Action::make('download')
                    ->label(__('account.export.ready.action'))
                    ->url($this->url, shouldOpenInNewTab: true)
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}
