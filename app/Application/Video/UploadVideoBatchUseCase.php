<?php

declare(strict_types=1);

namespace App\Application\Video;

use App\DTO\Video\BatchVideoDto;
use App\Models\Team;
use App\Models\User;
use App\Services\Channel\UploadTargetChannelService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Submits several uploaded videos. Each one stands on its own: a failure leaves the others alone.
 */
final readonly class UploadVideoBatchUseCase
{
    public function __construct(
        private UploadVideoUseCase $uploadVideo,
        private UploadTargetChannelService $channels,
    ) {
    }

    /**
     * @param array<string, BatchVideoDto> $videos by any key of the caller
     * @return list<string> keys of the videos that could not be submitted
     */
    public function handle(array $videos, User $user, ?Team $team): array
    {
        $failed = [];
        foreach ($videos as $key => $video) {
            $channel = $this->channels->resolveSelection($team, $video->preferredChannelId);

            try {
                $this->uploadVideo->handle($video->file, $video->startSec, $video->endSec, $user, $team, [
                    'note' => $video->note,
                    'bundle_key' => $video->bundleKey,
                    'role' => $video->role,
                    'preferred_channel_id' => $channel?->getKey(),
                    'preferred_channel' => $channel?->name,
                ]);
            } catch (Throwable $exception) {
                Log::error('One video of a multiple upload failed', [
                    'user_id' => $user->getKey(),
                    'exception' => $exception,
                ]);
                $failed[] = (string) $key;
            }
        }

        return $failed;
    }
}
