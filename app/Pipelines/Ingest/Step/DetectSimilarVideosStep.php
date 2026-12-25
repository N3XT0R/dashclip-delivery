<?php

declare(strict_types=1);

namespace App\Pipelines\Ingest\Step;

use App\Enum\Ingest\IngestStepEnum;
use App\Exceptions\Video\VideoFingerprintException;
use App\Pipelines\Ingest\Context\IngestContext;
use App\Repository\VideoSimilarityRepository;
use App\Services\Storage\StorageDiskService;
use App\Services\Video\Similarity\VideoSimilarityDetectionService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Looks for earlier videos showing the same scene while the file is still on local storage. Only
 * a hint for review: a failure here never stops the ingest and no video is rejected.
 */
readonly class DetectSimilarVideosStep implements IngestStepInterface
{
    public function __construct(
        private VideoSimilarityDetectionService $detection,
        private VideoSimilarityRepository $repository,
        private StorageDiskService $disks,
    ) {
    }

    public function name(): IngestStepEnum
    {
        return IngestStepEnum::DetectSimilarVideos;
    }

    public function dependsOn(): array
    {
        return [
            IngestStepEnum::LookupAndUpdateVideoHash,
        ];
    }

    public function isApplicable(IngestContext $context): bool
    {
        return !$context->isDuplicate
            && !$context->isInvalid
            && $this->disks->isLocal((string) $context->video->disk)
            && !$this->repository->hasFingerprint($context->video);
    }

    public function handle(IngestContext $context): IngestContext
    {
        $video = $context->video;

        try {
            $this->detection->detect($video, Storage::disk($video->disk)->path($video->path));
        } catch (VideoFingerprintException $exception) {
            Log::warning('Similarity check skipped', ['video_id' => $video->getKey(), 'reason' => $exception->getMessage()]);
        }

        return $context;
    }
}
