<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Download;
use App\Services\Webhook\WebhookVideoEventService;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells the submitting team's endpoints when a channel downloads one of its videos.
 */
class DownloadObserver extends BaseObserver
{
    public function created(Download|Model $model): void
    {
        app(WebhookVideoEventService::class)->downloaded($model);
    }
}
