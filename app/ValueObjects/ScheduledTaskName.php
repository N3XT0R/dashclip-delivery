<?php

declare(strict_types=1);

namespace App\ValueObjects;

use Illuminate\Console\Scheduling\Event;

/**
 * Stable name of a scheduled task: the console command without the binary paths and options, so a
 * changed option or description keeps the recorded history. Other tasks use their description, or
 * else their shell command or summary.
 */
final readonly class ScheduledTaskName
{
    private function __construct(public string $value)
    {
    }

    public static function of(Event $event): self
    {
        if (preg_match("/'?artisan'?\\s+'?([\\w:.-]+)/", (string) $event->command, $match) === 1) {
            return new self($match[1]);
        }

        if (filled($event->description)) {
            return new self((string) $event->description);
        }

        return new self((string) ($event->command ?? $event->getSummaryForDisplay()));
    }
}
