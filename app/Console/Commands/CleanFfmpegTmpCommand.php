<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CleanFfmpegTmpCommand extends Command
{
    protected $signature = 'clean:ffmpeg-tmp {--older-than=2 : Delete files older than this many hours}';

    protected $description = 'Remove stale FFmpeg temporary files and workspaces from storage/app/ffmpeg-tmp';

    public function handle(): int
    {
        $dir = storage_path('app/ffmpeg-tmp');

        if (!is_dir($dir)) {
            return self::SUCCESS;
        }

        $olderThan = (int) $this->option('older-than');
        $cutoff = now()->subHours($olderThan)->getTimestamp();
        $deleted = 0;

        foreach (File::files($dir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
                $deleted++;
            }
        }

        // laravel-ffmpeg 9 works in one laravel-ffmpeg-* directory per operation.
        // An aborted worker can leave such a directory behind.
        foreach (File::directories($dir) as $directory) {
            if (str_starts_with(basename($directory), 'laravel-ffmpeg-') && filemtime($directory) < $cutoff) {
                File::deleteDirectory($directory);
                $deleted++;
            }
        }

        if ($deleted > 0) {
            $this->info("Deleted {$deleted} stale FFmpeg temp file(s).");
        }

        return self::SUCCESS;
    }
}
