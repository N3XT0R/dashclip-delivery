<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Video;
use Illuminate\Database\Eloquent\Model;
use Log;
use Throwable;

class VideoObserver extends BaseObserver
{

    public function forceDeleting(Video|Model $model): bool
    {
        $paths = $model->storedFilePaths();
        if ($paths === []) {
            return true;
        }

        $path = $paths[0];
        try {
            $storageDisk = $model->getDisk();
            foreach ($paths as $path) {
                if ($storageDisk->exists($path) && !$storageDisk->delete($path)) {
                    Log::warning('video delete failed', ['video_id' => $model->getKey(), 'path' => $path]);
                    return false;
                }
            }
        } catch (Throwable $e) {
            Log::error(
                'File delete threw',
                ['video_id' => $model->getKey(), 'path' => $path, 'err' => $e->getMessage(), 'exception' => $e]
            );
            return false;
        }

        return true;
    }

    public function deleting(Video|Model $model)
    {
        $model->clips()->delete();
    }
}
