<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\Help\HelpSyncFailedException;
use App\Services\Help\HelpSyncService;
use Illuminate\Console\Command;

class SyncHelpCommand extends Command
{
    protected $signature = 'help:sync';

    protected $description = 'Copy the texts of the help site for the search in the portal';

    public function handle(HelpSyncService $help): int
    {
        try {
            $this->info(sprintf('Copied %d help section(s).', $help->sync()));
        } catch (HelpSyncFailedException $exception) {
            $this->error($exception->getMessage() . ' The previous texts stay searchable.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
