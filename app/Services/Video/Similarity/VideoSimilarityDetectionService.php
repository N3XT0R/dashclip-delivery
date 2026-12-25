<?php

declare(strict_types=1);

namespace App\Services\Video\Similarity;

use App\Exceptions\Video\VideoFingerprintException;
use App\Models\Video;
use App\Repository\VideoSimilarityRepository;

/**
 * Fingerprints a new video and records every earlier video that looks like it for review.
 */
readonly class VideoSimilarityDetectionService
{
    /** Share of matching frames from which two videos are offered for review. */
    public const float THRESHOLD = 0.8;

    public function __construct(
        private VideoFingerprintService $fingerprints,
        private VideoSimilarityService $similarity,
        private VideoSimilarityRepository $repository,
    ) {
    }

    /**
     * @param Video $video the new video
     * @param string $absolutePath local path of its file
     * @return int number of possible duplicates found
     * @throws VideoFingerprintException when the file cannot be read
     */
    public function detect(Video $video, string $absolutePath): int
    {
        $started = hrtime(true);
        $frames = $this->fingerprints->fingerprint($absolutePath);
        $this->repository->storeFingerprint($video, $frames, (int) ((hrtime(true) - $started) / 1_000_000));

        $matches = 0;
        foreach ($this->repository->otherFingerprints($video) as $other) {
            $score = $this->similarity->score($frames, $other->frames);
            if ($score >= self::THRESHOLD) {
                $this->repository->recordMatch($video, (int) $other->video_id, $score);
                $matches++;
            }
        }

        return $matches;
    }
}
