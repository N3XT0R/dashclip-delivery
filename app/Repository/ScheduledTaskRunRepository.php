<?php

declare(strict_types=1);

namespace App\Repository;

use App\Models\ScheduledTaskRun;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ScheduledTaskRunRepository
{
    /**
     * @param string $task name of the scheduled task
     * @param CarbonInterface $at when the run finished
     * @return void
     */
    public function recordSuccess(string $task, CarbonInterface $at): void
    {
        ScheduledTaskRun::query()->updateOrCreate(
            ['task' => $task],
            ['last_succeeded_at' => $at, 'last_exit_code' => 0],
        );
    }

    /**
     * @param string $task name of the scheduled task
     * @param CarbonInterface $at when the run failed
     * @param int|null $exitCode exit code of the run, null when it ended with an exception
     * @return void
     */
    public function recordFailure(string $task, CarbonInterface $at, ?int $exitCode): void
    {
        ScheduledTaskRun::query()->updateOrCreate(
            ['task' => $task],
            ['last_failed_at' => $at, 'last_exit_code' => $exitCode],
        );
    }

    /**
     * @return Collection<string, ScheduledTaskRun> recorded runs by task name
     */
    public function all(): Collection
    {
        return ScheduledTaskRun::query()->get()->keyBy('task');
    }
}
