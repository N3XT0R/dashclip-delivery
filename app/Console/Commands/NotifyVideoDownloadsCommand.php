<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DownloadNotificationService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;

class NotifyVideoDownloadsCommand extends Command implements Isolatable
{
    protected $signature = 'notify:video-downloads';
    protected $description = 'Tells submitters which channels downloaded their videos since the last run.';

    public function handle(DownloadNotificationService $service): int
    {
        $this->info("Submitters notified: {$service->notifyPending()}");

        return self::SUCCESS;
    }
}
