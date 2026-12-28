<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Video\ResumableUploadService;
use Illuminate\Console\Command;

final class CleanExpiredUploadsCommand extends Command
{
    protected $signature = 'uploads:clean-expired';

    protected $description = 'Remove resumable uploads that were not continued in time';

    public function handle(ResumableUploadService $uploads): int
    {
        $this->info("Removed {$uploads->removeExpired()} expired upload(s).");

        return self::SUCCESS;
    }
}
