<?php

declare(strict_types=1);

namespace App\Console\Commands\VideoProcessing;

use App\Enum\ProcessingStatusEnum;
use App\ValueObjects\StaleVideoRequeueRuleValueObject;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'video-processing:requeue-failed',
    description: 'Requeue failed videos for processing',
)]
class RequeueFailedVideosCommand extends AbstractRequeueStaleVideosCommand
{
    protected function getRequeueRule(): StaleVideoRequeueRuleValueObject
    {
        return new StaleVideoRequeueRuleValueObject(
            status: ProcessingStatusEnum::Failed,
            staleAfterMinutes: 60,
            errorLogMessage: 'Error requeuing failed videos',
        );
    }
}
