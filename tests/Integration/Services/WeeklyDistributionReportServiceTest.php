<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Console\Commands\AssignDistribute;
use App\Enum\BatchTypeEnum;
use App\Enum\Distribution\WeeklyRunStatusEnum;
use App\Enum\Guard\GuardEnum;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Mail\WeeklyDistributionReportMail;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Services\WeeklyDistributionReportService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class WeeklyDistributionReportServiceTest extends DatabaseTestCase
{
    private Carbon $startedAt;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 08:05:00');
        $this->startedAt = Carbon::parse('2026-12-14 08:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testCountsTheFiguresOfTheWeek(): void
    {
        $batch = Batch::factory()->create(['type' => BatchTypeEnum::ASSIGN->value, 'started_at' => '2026-12-14 08:01:00']);
        $offers = Assignment::factory()->count(2)->create(['batch_id' => $batch->getKey()]);
        $lastWeek = Batch::factory()->create(['type' => BatchTypeEnum::ASSIGN->value, 'started_at' => '2026-12-07 08:00:00']);
        Assignment::factory()->create(['batch_id' => $lastWeek->getKey()]);
        Download::factory()->forAssignment($offers[0])->at(Carbon::parse('2026-12-12 10:00:00'))->create();
        Download::factory()->forAssignment($offers[0])->at(Carbon::parse('2026-12-13 10:00:00'))->create();
        Download::factory()->forAssignment($offers[1])->at(Carbon::parse('2026-12-01 10:00:00'))->create();
        Assignment::factory()->create([
            'batch_id' => $lastWeek->getKey(),
            'status' => StatusEnum::REJECTED->value,
            'updated_at' => '2026-12-10 10:00:00',
        ]);
        Assignment::factory()->create([
            'batch_id' => $lastWeek->getKey(),
            'status' => StatusEnum::REJECTED->value,
            'updated_at' => '2026-12-01 10:00:00',
        ]);
        Video::factory()->create(['processing_status' => ProcessingStatusEnum::Failed, 'updated_at' => '2026-12-11 10:00:00']);
        Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed, 'created_at' => '2026-12-01 10:00:00']);

        $report = $this->service()->build($this->startedAt, Command::SUCCESS, null);

        self::assertSame(WeeklyRunStatusEnum::SUCCESS, $report->status);
        self::assertSame('2026-12-07 08:05:00', $report->from->toDateTimeString());
        self::assertSame(2, $report->offers);
        self::assertSame(1, $report->downloads);
        self::assertSame(1, $report->returns);
        self::assertSame(1, $report->failedVideos);
        self::assertSame(1, $report->backlog);
        self::assertSame('2026-W51', $report->week());
    }

    /**
     * @return array<string, array{int, bool, WeeklyRunStatusEnum}>
     */
    public static function outcomes(): array
    {
        return [
            'empty run' => [Command::SUCCESS, true, WeeklyRunStatusEnum::EMPTY],
            'partial success' => [AssignDistribute::PARTIAL_FAILURE, true, WeeklyRunStatusEnum::PARTIAL],
            'failed run' => [Command::FAILURE, false, WeeklyRunStatusEnum::FAILED],
        ];
    }

    #[DataProvider('outcomes')]
    public function testTellsEmptyPartialAndFailedRunsApart(int $exitCode, bool $distributed, WeeklyRunStatusEnum $status): void
    {
        if ($distributed) {
            Batch::factory()->create(['type' => BatchTypeEnum::ASSIGN->value, 'started_at' => '2026-12-14 08:01:00']);
        }

        $report = $this->service()->build($this->startedAt, $exitCode, $distributed ? null : 'assign:expire');

        self::assertSame($status, $report->status);
        self::assertSame($distributed ? 0 : null, $report->offers);
    }

    public function testSendsTheReportOncePerWeekToAdministratorsOnly(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        User::factory()->admin(GuardEnum::STANDARD)->create();
        User::factory()->standard()->create();
        $service = $this->service();
        $report = $service->build($this->startedAt, Command::FAILURE, 'assign:expire');

        self::assertTrue($service->sendOnce($report));
        self::assertFalse($service->sendOnce($service->build($this->startedAt, Command::SUCCESS, null)));

        Mail::assertQueuedCount(1);
        Mail::assertQueued(WeeklyDistributionReportMail::class, fn (WeeklyDistributionReportMail $mail): bool => $mail->hasTo($admin->email));
        $this->assertDatabaseHas('weekly_reports', ['week' => '2026-W51', 'status' => 'failed']);
    }

    public function testTheMailNamesStatusStepAndMissingData(): void
    {
        app()->setLocale('en');
        $report = $this->service()->build($this->startedAt, Command::FAILURE, 'assign:expire');

        $html = (new WeeklyDistributionReportMail(User::factory()->make(['name' => 'Ada']), $report))->render();

        self::assertStringContainsString('Weekly distribution report 2026-W51: Failed', $html);
        self::assertStringContainsString('The run stopped at the step assign:expire.', $html);
        self::assertStringContainsString('no data', $html);
        self::assertStringContainsString('each offer once', $html);
    }

    private function service(): WeeklyDistributionReportService
    {
        return $this->app->make(WeeklyDistributionReportService::class);
    }
}
