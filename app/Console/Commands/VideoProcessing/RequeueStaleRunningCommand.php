<?php

declare(strict_types=1);

namespace App\Console\Commands\VideoProcessing;

use App\Enum\ProcessingStatusEnum;
use App\ValueObjects\StaleVideoRequeueRuleValueObject;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'video-processing:requeue-stale-running',
    description: <<<'DESCRIPTION'
Requeue videos that have been in the running state for too long (potentially stuck), and are likely to be stale
DESCRIPTION,
)]
class RequeueStaleRunningCommand extends AbstractRequeueStaleVideosCommand
{
    protected function getRequeueRule(): StaleVideoRequeueRuleValueObject
    {
        return new StaleVideoRequeueRuleValueObject(
            status: ProcessingStatusEnum::Running,
            staleAfterMinutes: 120,
            errorLogMessage: 'Error requeuing stale running videos',
        );
    }
}
