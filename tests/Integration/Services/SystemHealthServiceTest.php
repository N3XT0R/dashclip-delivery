<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Enum\Health\ProcessHealthStatusEnum;
use App\Models\ScheduledTaskRun;
use App\Services\SystemHealthService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\DatabaseTestCase;

final class SystemHealthServiceTest extends DatabaseTestCase
{
    private Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 12:20:00');
        $this->app->make(ConsoleKernel::class)->bootstrap();
        $this->schedule = new Schedule();
        $this->app->instance(Schedule::class, $this->schedule);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testDerivesTheStateOfEveryProcessFromItsSchedule(): void
    {
        $this->schedule->command('demo:healthy')->hourly();
        $this->schedule->command('demo:missed')->hourly();
        $this->schedule->command('demo:running')->dailyAt('12:00');
        $this->schedule->command('demo:stuck')->dailyAt('10:00');
        $this->schedule->command('demo:broken')->hourly();
        $this->schedule->command('demo:new')->hourly();
        $this->recordRun('demo:healthy', succeeded: '2026-12-16 12:01:00');
        $this->recordRun('demo:missed', succeeded: '2026-12-16 10:30:00');
        $this->recordRun('demo:running', succeeded: '2026-12-15 12:05:00');
        $this->recordRun('demo:stuck', succeeded: '2026-12-15 10:05:00');
        $this->recordRun('demo:broken', succeeded: '2026-12-16 11:01:00', failed: '2026-12-16 12:01:00');

        $processes = collect($this->app->make(SystemHealthService::class)->snapshot()->processes)
            ->keyBy('task');

        self::assertSame(ProcessHealthStatusEnum::OK, $processes['demo:healthy']['status']);
        self::assertSame(ProcessHealthStatusEnum::OVERDUE, $processes['demo:missed']['status']);
        self::assertSame(ProcessHealthStatusEnum::OK, $processes['demo:running']['status']);
        self::assertSame(ProcessHealthStatusEnum::OVERDUE, $processes['demo:stuck']['status']);
        self::assertSame(ProcessHealthStatusEnum::FAILED, $processes['demo:broken']['status']);
        self::assertSame(ProcessHealthStatusEnum::UNKNOWN, $processes['demo:new']['status']);
        self::assertSame('2026-12-16 12:00:00', $processes['demo:healthy']['due_at']->toDateTimeString());
        self::assertSame('2026-12-16 10:00:00', $processes['demo:stuck']['due_at']->toDateTimeString());
        self::assertSame(
            ['demo:broken', 'demo:missed', 'demo:stuck', 'demo:healthy', 'demo:new', 'demo:running'],
            $processes->keys()->all(),
        );
    }

    public function testCountsWaitingAndFailedJobs(): void
    {
        $this->app->instance('queue.failer', new DatabaseUuidFailedJobProvider(
            $this->app->make('db'),
            (string) config('database.default'),
            'failed_jobs',
        ));
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'RuntimeException',
            'failed_at' => now(),
        ]);

        $queue = $this->app->make(SystemHealthService::class)->snapshot()->queue;

        self::assertSame(['pending' => 0, 'failed' => 1], $queue);
    }

    public function testAnUnreachableQueueIsMarkedAsNotMeasurable(): void
    {
        $queues = Mockery::mock(QueueFactory::class);
        $queues->shouldReceive('connection')->andThrow(new RuntimeException('connection refused'));
        $this->app->instance(QueueFactory::class, $queues);

        self::assertNull($this->app->make(SystemHealthService::class)->snapshot()->queue['pending']);
    }

    public function testAFailureStoreWithoutCountIsMarkedAsNotMeasurable(): void
    {
        $this->app->instance('queue.failer', Mockery::mock(FailedJobProviderInterface::class));

        self::assertNull($this->app->make(SystemHealthService::class)->snapshot()->queue['failed']);
    }

    public function testMeasuresLocalDisksAndMarksMissingOnes(): void
    {
        config()->set('filesystems.disks', [
            'videos' => ['driver' => 'local', 'root' => sys_get_temp_dir()],
            'gone' => ['driver' => 'local', 'root' => sys_get_temp_dir().'/missing-'.Str::random()],
            'remote' => ['driver' => 's3'],
        ]);

        $health = $this->app->make(SystemHealthService::class)->snapshot();
        $disks = collect($health->disks)->keyBy('disk');

        self::assertSame(['videos', 'gone'], $disks->keys()->all());
        self::assertGreaterThan(0, $disks['videos']['total']);
        self::assertIsFloat($disks['videos']['used_percent']);
        self::assertSame(
            ['disk' => 'gone', 'free' => null, 'total' => null, 'used_percent' => null, 'warning' => false],
            $disks['gone'],
        );
        self::assertSame($disks['videos']['warning'], $health->hasDiskWarning());
    }

    private function recordRun(string $task, string $succeeded, ?string $failed = null): void
    {
        ScheduledTaskRun::factory()->create([
            'task' => $task,
            'last_succeeded_at' => $succeeded,
            'last_failed_at' => $failed,
        ]);
    }
}
