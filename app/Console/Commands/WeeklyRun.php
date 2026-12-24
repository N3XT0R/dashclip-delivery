<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enum\CommandExitCodeEnum;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Support\Facades\Log;

class WeeklyRun extends Command implements Isolatable
{
    protected $signature = 'weekly:run';
    protected $description = 'expire, distribute, mark finished videos, notify';

    /**
     * Stop on a failed prerequisite but still deliver offers from successful uploader pools. A step that
     * is already running on its own schedule is skipped instead of being started a second time.
     */
    public function handle(): int
    {
        $steps = ['assign:uploader', 'assign:expire', 'assign:distribute', 'videos:mark-distributed'];
        if (defined('IS_TESTING') || app()->environment('production')) {
            $steps[] = 'notify:offers';
        }

        $result = self::SUCCESS;
        foreach ($steps as $step) {
            $exitCode = $this->call($step, ['--isolated' => CommandExitCodeEnum::ALREADY_RUNNING->value]);
            if ($exitCode === self::SUCCESS) {
                continue;
            }

            if ($exitCode === CommandExitCodeEnum::ALREADY_RUNNING->value) {
                $this->warn("{$step} is already running elsewhere. Continuing with the next step.");
                Log::warning('Weekly run skipped a step that is already running', ['command' => $step]);
                continue;
            }

            if ($step === 'assign:distribute' && $exitCode === AssignDistribute::PARTIAL_FAILURE) {
                $this->warn('assign:distribute failed for some uploaders. Continuing with available offers.');
                $result = $exitCode;
                continue;
            }

            $this->error("Weekly run stopped at {$step} (exit code {$exitCode}).");

            return $exitCode;
        }

        return $result;
    }
}
