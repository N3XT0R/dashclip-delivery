<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\ProcessWebDavZipJob;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Support\Facades\Storage;

final class IngestWebDavCommand extends Command implements Isolatable
{
    protected $signature = 'ingest:webdav {--disk=import : Storage disk to scan}';

    protected $description = 'Scan all WebDAV user directories for unprocessed ZIP archives and queue them for ingest';

    /** A ZIP that changed within this time may still be written. */
    private const int SETTLE_MINUTES = 5;

    public function handle(): int
    {
        $disk = (string) $this->option('disk');
        $storage = Storage::disk($disk);
        $root = config('webdav-server.storage.spaces.default.root', 'webdav');
        $settledBefore = now()->subMinutes(self::SETTLE_MINUTES)->getTimestamp();
        $queued = 0;

        foreach ($storage->directories($root) as $userDir) {
            $userId = $this->uploaderIdFromDirectory($userDir);

            foreach ($storage->files($userDir) as $file) {
                if (str_ends_with(strtolower($file), '.zip') && $storage->lastModified($file) <= $settledBefore) {
                    ProcessWebDavZipJob::dispatch(disk: $disk, path: $file, userId: $userId);
                    $queued++;
                }
            }
        }

        $this->info("Queued {$queued} ZIP archive(s) for ingest.");

        return self::SUCCESS;
    }

    /**
     * The WebDAV server stores uploads in one folder per account owner, named after the user id.
     */
    private function uploaderIdFromDirectory(string $userDir): ?int
    {
        $name = basename($userDir);

        return ctype_digit($name) ? (int) $name : null;
    }
}
