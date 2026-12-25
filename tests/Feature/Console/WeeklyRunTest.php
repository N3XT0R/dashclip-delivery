<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Console\Commands\AssignUploader;
use App\Enum\BatchTypeEnum;
use App\Enum\Distribution\WeeklyRunStatusEnum;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Mail\WeeklyDistributionReportMail;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use Illuminate\Console\CacheCommandMutex;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\DatabaseTestCase;

final class WeeklyRunTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 08:00:00');
        Channel::query()->delete();
    }

    public function testFailedDistributionStopsBeforeMarkingOrNotifying(): void
    {
        Mail::fake();
        $this->video();

        $this->artisan('weekly:run')
            ->expectsOutputToContain('failed=1')
            ->expectsOutputToContain('assign:distribute')
            ->doesntExpectOutputToContain('Marked ')
            ->doesntExpectOutputToContain('no channels with new offers')
            ->assertExitCode(Command::FAILURE);

        Mail::assertNothingOutgoing();
    }

    public function testUnfinishedDistributionDoesNotTriggerNotifications(): void
    {
        Mail::fake();
        Channel::factory()->create(['weekly_quota' => 5]);
        $this->video();
        Batch::updating(static function (Batch $batch): void {
            if (isset($batch->stats['assigned'])) {
                throw new RuntimeException('Cannot finish distribution');
            }
        });

        $this->artisan('weekly:run')
            ->expectsOutputToContain('Cannot finish distribution')
            ->expectsOutputToContain('assign:distribute')
            ->doesntExpectOutputToContain('no channels with new offers')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseHas('assignments', ['status' => StatusEnum::QUEUED->value]);
        Mail::assertNothingOutgoing();
    }

    public function testPartialDistributionNotifiesSuccessfulChannelAndReportsFailure(): void
    {
        Mail::fake();
        $open = Channel::factory()->create(['weekly_quota' => 5]);
        $paused = Channel::factory()->create(['is_video_reception_paused' => true]);
        $team = Team::factory()->forUser(User::factory()->create())->create();
        $team->channelAssignments()->create(['channel_id' => $paused->getKey(), 'quota' => 5]);
        $this->video($team);
        $this->video();

        $this->artisan('weekly:run')
            ->expectsOutputToContain('assign:distribute')
            ->assertExitCode(3);

        $this->assertDatabaseHas('assignments', [
            'channel_id' => $open->getKey(),
            'status' => StatusEnum::NOTIFIED->value,
        ]);
        Mail::assertOutgoingCount(1);
    }

    public function testSuccessfulRunNotifiesTheReceivingChannel(): void
    {
        Mail::fake();
        Channel::factory()->create(['weekly_quota' => 5]);
        $this->video();

        $this->artisan('weekly:run')->assertSuccessful();

        $this->assertDatabaseHas('assignments', ['status' => StatusEnum::NOTIFIED->value]);
        Mail::assertOutgoingCount(1);
    }

    public function testNotificationFailureReachesTheScheduler(): void
    {
        Mail::fake();
        Channel::factory()->create(['weekly_quota' => 5]);
        $this->video();
        Batch::creating(static function (Batch $batch): void {
            if ($batch->type === BatchTypeEnum::NOTIFY->value) {
                throw new RuntimeException('Cannot record notifications');
            }
        });

        $this->artisan('weekly:run')
            ->expectsOutputToContain('notify:offers')
            ->assertExitCode(Command::FAILURE);
    }

    public function testEmptyRunStillMarksFinishedVideosAndSucceeds(): void
    {
        $this->artisan('weekly:run')
            ->expectsOutputToContain('Assigned=0')
            ->expectsOutputToContain('Marked 0')
            ->assertSuccessful();
    }

    public function testAStoppedRunStillReportsToTheAdministrators(): void
    {
        Mail::fake();
        User::factory()->admin()->create();
        $this->video();

        $this->artisan('weekly:run')->assertExitCode(Command::FAILURE);

        Mail::assertQueued(WeeklyDistributionReportMail::class, fn (WeeklyDistributionReportMail $mail): bool => $mail->report->status === WeeklyRunStatusEnum::FAILED
            && $mail->report->failedStep === 'assign:distribute');
    }

    public function testStepThatIsAlreadyRunningIsSkippedAndTheRunContinues(): void
    {
        Mail::fake();
        Log::spy();
        Channel::factory()->create(['weekly_quota' => 5]);
        $this->video();
        $this->app->make(CacheCommandMutex::class)->create($this->app->make(AssignUploader::class));

        $this->artisan('weekly:run')
            ->expectsOutputToContain('assign:uploader is already running elsewhere')
            ->assertSuccessful();

        $this->assertDatabaseHas('assignments', ['status' => StatusEnum::NOTIFIED->value]);
        Log::shouldHaveReceived('warning')
            ->with('Weekly run skipped a step that is already running', ['command' => 'assign:uploader']);
    }

    private function video(?Team $team = null): void
    {
        Video::factory()->create([
            'team_id' => $team?->getKey(),
            'processing_status' => ProcessingStatusEnum::Completed,
        ]);
    }
}
