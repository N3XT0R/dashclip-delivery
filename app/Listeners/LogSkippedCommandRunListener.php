<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enum\CommandExitCodeEnum;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Support\Facades\Log;

/**
 * Records console runs that were skipped because the same command still held its lock, so skipped
 * scheduled starts can be traced afterwards.
 */
final class LogSkippedCommandRunListener
{
    /** Log the command name of a run that ended with ALREADY_RUNNING; other runs are ignored. */
    public function handle(CommandFinished $event): void
    {
        if ($event->exitCode !== CommandExitCodeEnum::ALREADY_RUNNING->value) {
            return;
        }

        Log::warning('Skipped a command run that is already running', ['command' => $event->command]);
    }
}
