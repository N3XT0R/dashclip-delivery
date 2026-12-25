<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\Video\VideoSimilarityStatusEnum;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoFingerprint;
use App\Models\VideoSimilarityMatch;
use Illuminate\Support\LazyCollection;

class VideoSimilarityRepository
{
    /**
     * @param Video $video the fingerprinted video
     * @param list<string> $frames frame hashes
     * @param int $durationMs time it took to build the fingerprint
     * @return VideoFingerprint
     */
    public function storeFingerprint(Video $video, array $frames, int $durationMs): VideoFingerprint
    {
        return VideoFingerprint::query()->updateOrCreate(
            ['video_id' => $video->getKey()],
            ['frames' => $frames, 'duration_ms' => $durationMs],
        );
    }

    public function hasFingerprint(Video $video): bool
    {
        return VideoFingerprint::query()->where('video_id', $video->getKey())->exists();
    }

    /**
     * Fingerprints of all other videos, whoever uploaded them.
     *
     * @param Video $video the video to leave out
     * @return LazyCollection<int, VideoFingerprint>
     */
    public function otherFingerprints(Video $video): LazyCollection
    {
        return VideoFingerprint::query()
            ->where('video_id', '!=', $video->getKey())
            ->select(['id', 'video_id', 'frames'])
            ->lazyById(200);
    }

    public function recordMatch(Video $video, int $similarVideoId, float $score): VideoSimilarityMatch
    {
        return VideoSimilarityMatch::query()->firstOrCreate(
            ['video_id' => $video->getKey(), 'similar_video_id' => $similarVideoId],
            ['score' => $score, 'status' => VideoSimilarityStatusEnum::OPEN],
        );
    }

    /**
     * Stores the reviewer's decision; the videos themselves stay untouched.
     *
     * @param VideoSimilarityMatch $match the possible duplicate
     * @param VideoSimilarityStatusEnum $status confirmed or dismissed
     * @param User $reviewer the administrator
     * @return void
     */
    public function review(VideoSimilarityMatch $match, VideoSimilarityStatusEnum $status, User $reviewer): void
    {
        $match->forceFill([
            'status' => $status,
            'reviewed_by' => $reviewer->getKey(),
            'reviewed_at' => now(),
        ])->save();
    }
}
