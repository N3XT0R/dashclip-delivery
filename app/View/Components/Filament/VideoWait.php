<?php

declare(strict_types=1);

namespace App\View\Components\Filament;

use App\DTO\Ingest\IngestStatusDto;
use App\Enum\ProcessingStatusEnum;
use App\Models\Video;
use App\Services\DistributionScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\View\Component;

final class VideoWait extends Component
{
    public function __construct(
        private readonly DistributionScheduleService $schedule,
        private readonly Video $video,
        private readonly IngestStatusDto $ingest,
    ) {
    }

    /**
     * Only explain the wait between successful processing and the first offer.
     */
    public function shouldRender(): bool
    {
        return !$this->video->trashed()
            && $this->video->processing_status === ProcessingStatusEnum::Completed
            && $this->video->assignments_count === 0;
    }

    /**
     * Show the last recorded decision only if it still applies to this processing run.
     */
    public function render(): View
    {
        $finishedAt = collect($this->ingest->steps)->where('status', 'completed')->max('finishedAt');
        $checkedAt = $this->video->distribution_checked_at
            ? Carbon::parse($this->video->distribution_checked_at)
            : null;
        if ($finishedAt && $checkedAt?->isBefore($finishedAt)) {
            $checkedAt = null;
        }

        $reason = $checkedAt ? $this->video->distribution_wait_reason : null;

        return view('components.filament.video-wait', [
            'since' => $finishedAt?->format('d.m.Y, H:i'),
            'checkedAt' => $checkedAt?->format('d.m.Y, H:i'),
            'reason' => match ($reason) {
                'waiting', 'deferred', 'skipped', 'failed' => __('ingest.wait.' . $reason),
                default => __('ingest.wait.unknown'),
            },
            'nextRun' => $this->schedule->nextRun()->format('d.m.Y, H:i T'),
        ]);
    }
}
