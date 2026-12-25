<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Video;
use App\Services\Webhook\WebhookVideoEventService;
use Illuminate\Database\Eloquent\Model;
use Log;
use Throwable;

class VideoObserver extends BaseObserver
{
    /** A new video means its file arrived; the team's endpoints hear about it. */
    public function created(Video|Model $model): void
    {
        app(WebhookVideoEventService::class)->uploadCompleted($model);
    }

    public function updated(Video|Model $model): void
    {
        if ($model->wasChanged('processing_status')) {
            $previous = $model->getRawOriginal('processing_status');
            app(WebhookVideoEventService::class)->processingStatusChanged(
                $model,
                $previous === null ? null : (string) $previous
            );
        }
    }

    public function forceDeleting(Video|Model $model): bool
    {
        $path = $model->getAttribute('path');
        if (!$path) {
            return true;
        }

        try {
            $storageDisk = $model->getDisk();
            if ($storageDisk->exists($path) && !$storageDisk->delete($path)) {
                Log::warning('video delete failed', ['video_id' => $model->getKey(), 'path' => $path]);
                return false;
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
