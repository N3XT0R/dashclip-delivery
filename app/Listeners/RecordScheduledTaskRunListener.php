<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enum\CommandExitCodeEnum;
use App\Repository\ScheduledTaskRunRepository;
use App\ValueObjects\ScheduledTaskName;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;

/**
 * Keeps the last successful and the last failed run of every scheduled task for the system health
 * view. A run skipped because the task was still running is neither.
 */
class RecordScheduledTaskRunListener
{
    public function __construct(private readonly ScheduledTaskRunRepository $runs)
    {
    }

    public function handleFinished(ScheduledTaskFinished $event): void
    {
        $exitCode = $event->task->exitCode;
        $task = ScheduledTaskName::of($event->task)->value;

        if ($exitCode === 0) {
            $this->runs->recordSuccess($task, now());
        } elseif ($exitCode !== null && $exitCode !== CommandExitCodeEnum::ALREADY_RUNNING->value) {
            $this->runs->recordFailure($task, now(), $exitCode);
        }
    }

    public function handleFailed(ScheduledTaskFailed $event): void
    {
        $this->runs->recordFailure(ScheduledTaskName::of($event->task)->value, now(), null);
    }
}
