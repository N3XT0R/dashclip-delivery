<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Exit codes with a meaning shared by several console commands.
 */
enum CommandExitCodeEnum: int
{
    /** The run was skipped because another run of the same command still holds its lock (EX_TEMPFAIL). */
    case ALREADY_RUNNING = 75;
}
