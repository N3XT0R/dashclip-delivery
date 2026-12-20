<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

class WeeklyRun extends Command
{
    protected $signature = 'weekly:run';
    protected $description = 'expire, distribute, mark finished videos, notify';

    /**
     * Stop on a failed prerequisite but still deliver offers from successful uploader pools.
     */
    public function handle(): int
    {
        $steps = ['assign:uploader', 'assign:expire', 'assign:distribute', 'videos:mark-distributed'];
        if (defined('IS_TESTING') || app()->environment('production')) {
            $steps[] = 'notify:offers';
        }

        $result = self::SUCCESS;
        foreach ($steps as $step) {
            $exitCode = $this->call($step);
            if ($exitCode === self::SUCCESS) {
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
