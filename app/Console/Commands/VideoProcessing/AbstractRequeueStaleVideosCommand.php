<?php

declare(strict_types=1);

namespace App\Console\Commands\VideoProcessing;

use App\Models\Video;
use App\Repository\VideoRepository;
use App\Services\Ingest\IngestRetryPolicy;
use App\ValueObjects\StaleVideoRequeueRuleValueObject;
use Illuminate\Support\LazyCollection;

/**
 * Requeues the videos that have stayed in one processing status for at least a given time, as far as
 * the retry policy allows: a step with no attempts left or with a permanent failure stays put.
 */
abstract class AbstractRequeueStaleVideosCommand extends AbstractRequeueVideosCommand
{
    private const int CHUNK_SIZE = 50;

    public function __construct(private readonly IngestRetryPolicy $retryPolicy)
    {
        parent::__construct();
    }

    final protected function getVideos(VideoRepository $videoRepository): LazyCollection
    {
        $rule = $this->getRequeueRule();
        $now = now();

        return $videoRepository->getLazyForRequeue(
            $now->copy()->subMinutes($rule->staleAfterMinutes),
            $rule->status,
            chunkSize: self::CHUNK_SIZE,
        )->filter(fn (Video $video): bool => $this->retryPolicy->mayRequeue($video, $now));
    }

    final protected function getErrorLogMessage(): string
    {
        return $this->getRequeueRule()->errorLogMessage;
    }

    /**
     * @return StaleVideoRequeueRuleValueObject Status, age limit and error message of this command.
     */
    abstract protected function getRequeueRule(): StaleVideoRequeueRuleValueObject;
}
