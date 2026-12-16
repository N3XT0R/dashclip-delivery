<?php

declare(strict_types=1);

namespace App\Console\Commands\VideoProcessing;

use App\Enum\ProcessingStatusEnum;
use App\ValueObjects\StaleVideoRequeueRuleValueObject;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'video-processing:requeue-never-ran',
    description: <<<'DESCRIPTION'
Requeue videos that have never been processed (i.e. never ran) and are likely to be stale
DESCRIPTION
)]
class RequeueNeverRanVideosCommand extends AbstractRequeueStaleVideosCommand
{
    protected function getRequeueRule(): StaleVideoRequeueRuleValueObject
    {
        return new StaleVideoRequeueRuleValueObject(
            status: ProcessingStatusEnum::Pending,
            staleAfterMinutes: 360,
            errorLogMessage: 'Error requeuing never ran videos',
        );
    }
}
