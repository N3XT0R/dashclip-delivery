<?php

declare(strict_types=1);

namespace App\Events\Video;

use App\Models\User;
use App\Models\Video;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Synchronous event about a video, optionally caused by a user.
 */
abstract class AbstractVideoEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param Video $video The video the event is about.
     * @param User|null $user The user who caused the event, if any.
     */
    public function __construct(
        public Video $video,
        public ?User $user = null,
    ) {
    }
}
