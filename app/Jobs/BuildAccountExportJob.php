<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use App\Notifications\AccountExportReadyNotification;
use App\Services\Account\AccountExportFileService;
use App\Services\Account\AccountExportService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Traits\Localizable;

/**
 * Collects a user's data in the background and sends them the link.
 */
class BuildAccountExportJob implements ShouldQueue, ShouldBeUnique
{
    use Localizable;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public int $uniqueFor = 1800;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly User $user)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->user->getKey();
    }

    public function handle(AccountExportService $exports, AccountExportFileService $files): void
    {
        if ($this->user->anonymized_at !== null) {
            return;
        }

        $file = $this->withLocale(
            $this->user->preferredLocale(),
            fn (): string => $exports->build($this->user),
        );

        $this->user->notify(new AccountExportReadyNotification($files->url($this->user, $file)));
        activity('account')->causedBy($this->user)->performedOn($this->user)->log('Data export created');
    }
}
