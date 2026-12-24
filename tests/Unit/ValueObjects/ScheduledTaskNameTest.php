<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use App\ValueObjects\ScheduledTaskName;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

final class ScheduledTaskNameTest extends TestCase
{
    public function testUsesTheCommandNameWithoutBinaryAndOptions(): void
    {
        $event = (new Schedule())->command('weekly:run --isolated=75');

        self::assertSame('weekly:run', ScheduledTaskName::of($event)->value);
    }

    public function testKeepsTheCommandNameWhenADescriptionIsSet(): void
    {
        $event = (new Schedule())->command('weekly:run')->description('Weekly distribution');

        self::assertSame('weekly:run', ScheduledTaskName::of($event)->value);
    }

    public function testUsesTheDescriptionOfOtherTasks(): void
    {
        $event = (new Schedule())->call(static fn (): null => null)->description('Nightly cleanup');

        self::assertSame('Nightly cleanup', ScheduledTaskName::of($event)->value);
    }

    public function testFallsBackToTheShellCommandOrTheSummary(): void
    {
        $schedule = new Schedule();

        self::assertSame('backup.sh', ScheduledTaskName::of($schedule->exec('backup.sh'))->value);
        self::assertSame('Callback', ScheduledTaskName::of($schedule->call(static fn (): null => null))->value);
    }
}
