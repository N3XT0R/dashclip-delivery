<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Filament;

use App\DTO\Ingest\IngestStatusDto;
use App\DTO\Ingest\IngestStepStatusDto;
use App\Enum\ProcessingStatusEnum;
use App\Models\Video;
use App\Services\DistributionScheduleService;
use App\View\Components\Filament\VideoWait;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class VideoWaitTest extends TestCase
{
    public function testTheLastRunExplainsTheWaitUntilTheFirstOffer(): void
    {
        $this->travelTo('2026-12-14 08:15:00');
        $video = new Video(['processing_status' => ProcessingStatusEnum::Completed]);
        $video->assignments_count = 0;
        $video->distribution_checked_at = '2026-12-14 08:01:00';
        $video->distribution_wait_reason = 'deferred';

        $component = $this->componentFor($video);
        self::assertTrue($component->shouldRender());
        $view = $component->render();
        self::assertSame('components.filament.video-wait', $view->name());
        self::assertSame([
            'since' => '14.12.2026, 07:25',
            'checkedAt' => '14.12.2026, 08:01',
            'reason' => 'Dein Wunschkanal konnte das Video beim letzten Lauf nicht annehmen.',
            'nextRun' => '21.12.2026, 08:00 CET',
        ], $view->getData());

        $video->assignments_count = 1;
        self::assertFalse($component->shouldRender());
        $video->assignments_count = 0;
        $video->deleted_at = now();
        self::assertFalse($component->shouldRender());
    }

    public function testReprocessingInvalidatesEarlierDecisionsAndKeepsTodaysUpcomingRun(): void
    {
        $this->travelTo('2026-12-14 07:59:00');
        $video = new Video(['processing_status' => ProcessingStatusEnum::Completed]);
        $video->distribution_checked_at = '2026-12-07 08:05:00';
        $video->distribution_wait_reason = 'waiting';

        $data = $this->componentFor($video)->render()->getData();

        self::assertSame('14.12.2026, 08:00 CET', $data['nextRun']);
        self::assertSame('Für dein Video liegt noch kein Wartegrund vor.', $data['reason']);
        self::assertNull($data['checkedAt']);
    }

    private function componentFor(Video $video): VideoWait
    {
        $ingest = new IngestStatusDto([
            new IngestStepStatusDto('validate_input_file', 'completed', Carbon::parse('2026-12-14 07:21:00')),
            new IngestStepStatusDto('generate_preview_for_clips', 'completed', Carbon::parse('2026-12-14 07:25:00')),
        ], 2, 2, 100, null);

        return new VideoWait($this->app->make(DistributionScheduleService::class), $video, $ingest);
    }
}
