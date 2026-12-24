<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Resources;

use App\Enum\Ingest\IngestStepEnum;
use App\Enum\ProcessingStatusEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Filament\Admin\Resources\Videos\Pages\ListVideos;
use App\Filament\Admin\Resources\Videos\VideoResource;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Video;
use App\Services\Ingest\IngestRetryPolicy;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class VideoProblemsTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 08:00:00');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function testRepeatedFailureShowsSafeStepDetailsAndLinksToTheVideo(): void
    {
        $step = IngestStepEnum::GeneratePreviewForVideoClips->value;
        $video = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Failed,
            'meta' => ['ingest' => [
                'current_step' => $step,
                'steps' => [$step => [
                    'status' => 'failed',
                    'attempts' => 3,
                    'finished_at' => '2026-12-13 22:54:00',
                    'error' => ['message' => '/private/upload/secret.mp4', 'type' => 'SecretException'],
                ]],
            ]],
            'updated_at' => now()->subHours(9),
        ]);
        $healthy = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]);

        $page = Livewire::test(ListVideos::class)
            ->assertCanSeeTableRecords([$healthy, $video])
            ->set('activeTab', 'failed')
            ->assertCanSeeTableRecords([$video])
            ->assertCanNotSeeTableRecords([$healthy])
            ->assertSeeText(__('ingest.steps.' . $step))
            ->assertSeeText(__('ingest.problems.attempts', ['count' => 3, 'max' => IngestRetryPolicy::MAX_ATTEMPTS]))
            ->assertSeeText(__('ingest.problems.hints.' . $step))
            ->assertSeeText(__('ingest.problems.repeated'))
            ->assertSeeText('13.12.2026 22:54')
            ->assertSee(VideoResource::getUrl('view', ['record' => $video]))
            ->assertDontSee('secret.mp4')
            ->assertDontSee('SecretException');

        $video->update(['processing_status' => ProcessingStatusEnum::Completed]);
        $page->call('$refresh')->assertCanNotSeeTableRecords([$video]);
    }

    public function testStalledRetryShowsTheLastFinishedStepWithoutAnOldError(): void
    {
        $step = IngestStepEnum::UploadVideoToDropbox->value;
        $video = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Running,
            'updated_at' => now()->subHours(4),
            'meta' => ['ingest' => [
                'current_step' => $step,
                'steps' => [
                    'validate_input_file' => ['finished_at' => '2026-12-14 01:00:00'],
                    'generate_preview_for_clips' => ['finished_at' => '2026-12-14 01:30:00'],
                    $step => ['status' => 'running', 'attempts' => 2, 'finished_at' => 'invalid timestamp'],
                ],
            ]],
        ]);

        Livewire::test(ListVideos::class)
            ->set('activeTab', 'running')
            ->assertCanSeeTableRecords([$video])
            ->assertSeeText(__('ingest.steps.' . $step))
            ->assertSeeText('14.12.2026 01:30')
            ->assertDontSeeText(__('ingest.problems.repeated'))
            ->assertDontSeeText(__('ingest.problems.hints.' . $step));
    }

    /** @return array<string, array{string, ProcessingStatusEnum, int}> */
    public static function staleStates(): array
    {
        return [
            'running' => ['running', ProcessingStatusEnum::Running, 2],
            'pending' => ['pending', ProcessingStatusEnum::Pending, 6],
            'waiting for the first offer' => ['waiting', ProcessingStatusEnum::Completed, 168],
        ];
    }

    #[DataProvider('staleStates')]
    public function testOnlyVideosAtOrPastTheThresholdAreListed(
        string $tab,
        ProcessingStatusEnum $status,
        int $hours,
    ): void {
        $cutoff = now()->subHours($hours);
        $stale = Video::factory()->create(['processing_status' => $status, 'updated_at' => $cutoff]);
        $recent = Video::factory()->create([
            'processing_status' => $status,
            'updated_at' => $cutoff->copy()->addSecond(),
        ]);
        $failed = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Failed]);

        Livewire::test(ListVideos::class)
            ->set('activeTab', $tab)
            ->assertCanSeeTableRecords([$stale])
            ->assertCanNotSeeTableRecords([$recent, $failed])
            ->assertTableColumnStateSet('updated_at', $stale->updated_at, $stale);
    }

    public function testFirstOfferRemovesTheVideoFromTheWaitingList(): void
    {
        $video = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Completed,
            'updated_at' => now()->subDays(10),
        ]);

        $page = Livewire::test(ListVideos::class)
            ->set('activeTab', 'waiting')
            ->assertCanSeeTableRecords([$video]);

        Assignment::factory()->forVideo($video)->create();

        $page->call('$refresh')->assertCanNotSeeTableRecords([$video]);
    }

    public function testAgeFilterNarrowsFailuresEvenWithoutStepMetadata(): void
    {
        $old = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Failed,
            'updated_at' => now()->subDays(2),
        ]);
        $recent = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Failed]);

        Livewire::test(ListVideos::class)
            ->set('activeTab', 'failed')
            ->assertCanSeeTableRecords([$old, $recent])
            ->assertSeeText(__('ingest.problems.unknown'))
            ->filterTable('inactive_hours', '24')
            ->assertCanSeeTableRecords([$old])
            ->assertCanNotSeeTableRecords([$recent]);
    }

    public function testAFailedVideoWithoutAttemptsLeftCanBeProcessedAgain(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $video = Video::factory()->create([
            'processing_status' => ProcessingStatusEnum::Failed,
            'meta' => ['ingest' => [
                'current_step' => 'upload_video_to_dropbox',
                'steps' => ['upload_video_to_dropbox' => [
                    'status' => 'failed',
                    'attempts' => IngestRetryPolicy::MAX_ATTEMPTS,
                ]],
            ]],
        ]);

        Livewire::test(ListVideos::class)
            ->assertTableActionHidden('retry_processing', $video)
            ->set('activeTab', 'failed')
            ->assertSeeText(__('ingest.problems.retry_states.exhausted'))
            ->callTableAction('retry_processing', $video)
            ->assertNotified(__('ingest.problems.retry.done'));

        self::assertSame(0, $video->fresh()->meta['ingest']['steps']['upload_video_to_dropbox']['attempts']);
        Event::assertDispatched(VideoQueuedForIngest::class, fn (VideoQueuedForIngest $e): bool => $e->video->is($video));
    }
}
