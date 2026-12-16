<?php

declare(strict_types=1);

namespace App\Console\Commands\VideoProcessing;

use App\Repository\VideoRepository;
use App\ValueObjects\StaleVideoRequeueRuleValueObject;
use Illuminate\Support\LazyCollection;

/**
 * Requeues the videos that have stayed in one processing status for at least a given time.
 */
abstract class AbstractRequeueStaleVideosCommand extends AbstractRequeueVideosCommand
{
    private const int CHUNK_SIZE = 50;

    final protected function getVideos(VideoRepository $videoRepository): LazyCollection
    {
        $rule = $this->getRequeueRule();

        return $videoRepository->getLazyForRequeue(
            now()->subMinutes($rule->staleAfterMinutes),
            $rule->status,
            chunkSize: self::CHUNK_SIZE,
        );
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
