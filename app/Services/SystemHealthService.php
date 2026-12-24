<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\Health\SystemHealthDto;
use App\Enum\Health\ProcessHealthStatusEnum;
use App\Models\ScheduledTaskRun;
use App\Repository\ScheduledTaskRunRepository;
use App\ValueObjects\ScheduledTaskName;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Cron\CronExpression;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Queue\Failed\CountableFailedJobProvider;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Throwable;

/**
 * Reads storage, queue and scheduled process state for the system health view. The schedule is
 * defined with the console commands, so they are loaded first, also in a web request. Late processes are
 * derived from their own schedule: a process is overdue when the run before the most recent due time
 * left no success, or the most recent one did not succeed within the grace period.
 */
class SystemHealthService
{
    /** Time a due run gets to finish before it counts as late. */
    private const int GRACE_MINUTES = 60;

    /** Used share of a disk from which it is reported. */
    private const float DISK_WARNING_PERCENT = 90.0;

    public function __construct(
        private readonly ConsoleKernel $console,
        private readonly Schedule $schedule,
        private readonly ScheduledTaskRunRepository $runs,
        private readonly QueueFactory $queues,
        private readonly FailedJobProviderInterface $failedJobs,
    ) {
    }

    public function snapshot(): SystemHealthDto
    {
        $now = CarbonImmutable::now();

        return new SystemHealthDto(
            measuredAt: $now,
            processes: $this->processes($now),
            queue: $this->queue(),
            disks: $this->disks(),
        );
    }

    /**
     * @return list<array{task: string, status: ProcessHealthStatusEnum, due_at: CarbonInterface,
     *     succeeded_at: CarbonInterface|null, failed_at: CarbonInterface|null}>
     */
    private function processes(CarbonImmutable $now): array
    {
        $runs = $this->runs->all();
        $this->console->bootstrap();

        return collect($this->schedule->events())
            ->map(function (Event $event) use ($now, $runs): array {
                $task = ScheduledTaskName::of($event)->value;
                $run = $runs->get($task);
                [$lastDue, $dueBefore] = $this->previousDueTimes($event, $now);

                return [
                    'task' => $task,
                    'status' => $this->statusOf($run, $now, $lastDue, $dueBefore),
                    'due_at' => $lastDue,
                    'succeeded_at' => $run?->last_succeeded_at,
                    'failed_at' => $run?->last_failed_at,
                ];
            })
            ->unique('task')
            ->sortBy([
                static fn (array $a, array $b): int => $b['status']->needsAttention() <=> $a['status']->needsAttention(),
                ['task', 'asc'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} the most recent due time and the one before
     */
    private function previousDueTimes(Event $event, CarbonImmutable $now): array
    {
        $cron = new CronExpression($event->expression);
        $timezone = $event->timezone ?? config('app.timezone');
        $local = $now->setTimezone($timezone);

        return [
            CarbonImmutable::instance($cron->getPreviousRunDate($local, 0, true))->setTimezone($now->getTimezone()),
            CarbonImmutable::instance($cron->getPreviousRunDate($local, 1, true))->setTimezone($now->getTimezone()),
        ];
    }

    private function statusOf(
        ?ScheduledTaskRun $run,
        CarbonImmutable $now,
        CarbonImmutable $lastDue,
        CarbonImmutable $dueBefore,
    ): ProcessHealthStatusEnum {
        $succeededAt = $run?->last_succeeded_at;
        $failedAt = $run?->last_failed_at;

        if ($succeededAt === null && $failedAt === null) {
            return ProcessHealthStatusEnum::UNKNOWN;
        }

        if ($failedAt !== null && ($succeededAt === null || $failedAt->greaterThan($succeededAt))) {
            return ProcessHealthStatusEnum::FAILED;
        }

        $lastDueIsLate = $now->greaterThanOrEqualTo($lastDue->addMinutes(self::GRACE_MINUTES));
        if ($succeededAt->lessThan($dueBefore) || ($lastDueIsLate && $succeededAt->lessThan($lastDue))) {
            return ProcessHealthStatusEnum::OVERDUE;
        }

        return ProcessHealthStatusEnum::OK;
    }

    /**
     * @return array{pending: int|null, failed: int|null}
     */
    private function queue(): array
    {
        return [
            'pending' => $this->measure(fn (): int => $this->queues->connection()->size()),
            'failed' => $this->measure(fn (): int|false => $this->failedJobs instanceof CountableFailedJobProvider
                ? $this->failedJobs->count()
                : false),
        ];
    }

    /**
     * @return list<array{disk: string, free: int|null, total: int|null, used_percent: float|null, warning: bool}>
     */
    private function disks(): array
    {
        return collect((array) config('filesystems.disks'))
            ->filter(static fn (array $disk): bool => ($disk['driver'] ?? null) === 'local')
            ->map(function (array $disk, string $name): array {
                $root = (string) ($disk['root'] ?? '');
                $free = $this->measure(static fn (): float|false => is_dir($root) ? disk_free_space($root) : false);
                $total = $this->measure(static fn (): float|false => is_dir($root) ? disk_total_space($root) : false);
                $usedPercent = $free !== null && $total !== null && $total > 0
                    ? round(($total - $free) / $total * 100, 1)
                    : null;

                return [
                    'disk' => $name,
                    'free' => $free === null ? null : (int) $free,
                    'total' => $total === null ? null : (int) $total,
                    'used_percent' => $usedPercent,
                    'warning' => $usedPercent !== null && $usedPercent >= self::DISK_WARNING_PERCENT,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Run one measurement; a failing or unavailable one yields null instead of a misleading value.
     *
     * @template TValue
     * @param callable(): (TValue|false) $read
     * @return TValue|null
     */
    private function measure(callable $read): mixed
    {
        try {
            $value = $read();
        } catch (Throwable) {
            return null;
        }

        return $value === false ? null : $value;
    }
}
