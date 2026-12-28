<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Account\AccountDeletionService;
use App\Services\Account\AccountExportFileService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;

class FinishAccountDeletionsCommand extends Command implements Isolatable
{
    protected $signature = 'accounts:finish-deletions';

    protected $description = 'Delete videos of removed accounts once their offers have ended, and expired data exports';

    public function handle(AccountDeletionService $deletions, AccountExportFileService $exports): int
    {
        $this->info(sprintf(
            'Deleted %d video(s) of removed accounts and %d expired data export(s).',
            $deletions->finishPending(),
            $exports->deleteExpired(),
        ));

        return self::SUCCESS;
    }
}
