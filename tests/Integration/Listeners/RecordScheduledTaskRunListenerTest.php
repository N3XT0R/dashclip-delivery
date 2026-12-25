<?php

declare(strict_types=1);

namespace Tests\Integration\Listeners;

use App\Models\ScheduledTaskRun;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\DatabaseTestCase;

final class RecordScheduledTaskRunListenerTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testRecordsSuccessAndFailureSeparately(): void
    {
        event(new ScheduledTaskFinished($this->task(0), 1.0));
        Carbon::setTestNow('2026-12-16 13:00:00');
        event(new ScheduledTaskFinished($this->task(1), 1.0));

        $run = ScheduledTaskRun::query()->sole();
        self::assertSame('assign:expire', $run->task);
        self::assertSame('2026-12-16 12:00:00', $run->last_succeeded_at->toDateTimeString());
        self::assertSame('2026-12-16 13:00:00', $run->last_failed_at->toDateTimeString());
        self::assertSame(1, $run->last_exit_code);
    }

    public function testAnExceptionCountsAsFailure(): void
    {
        event(new ScheduledTaskFailed($this->task(null), new RuntimeException('database unavailable')));

        $run = ScheduledTaskRun::query()->sole();
        self::assertNull($run->last_succeeded_at);
        self::assertSame('2026-12-16 12:00:00', $run->last_failed_at->toDateTimeString());
        self::assertNull($run->last_exit_code);
    }

    public function testASkippedOrBackgroundRunIsNotRecorded(): void
    {
        event(new ScheduledTaskFinished($this->task(75), 0.1));
        event(new ScheduledTaskFinished($this->task(null), 0.1));

        $this->assertDatabaseCount('scheduled_task_runs', 0);
    }

    private function task(?int $exitCode): Event
    {
        $event = (new Schedule())->command('assign:expire --isolated=75');
        $event->exitCode = $exitCode;

        return $event;
    }
}
