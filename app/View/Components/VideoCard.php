<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Application\Clips\GetPreviewUrl;
use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Clip;
use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\View\Component;

/**
 * One offered clip on the public offer page, with its preview, clip details and download actions.
 */
final class VideoCard extends Component
{
    /**
     * @param Assignment $assignment The offer, with `temp_url` set by the offer page.
     * @param bool $disabled Whether the clip can no longer be selected, for example after a download.
     */
    public function __construct(
        public Assignment $assignment,
        private readonly GetPreviewUrl $getPreviewUrl,
        public bool $disabled = false,
    ) {
    }

    /** Render the card from relations the offer page loaded in advance, so a card needs no own queries. */
    public function render(): View
    {
        // a video that is only marked as deleted keeps its entry and its preview until the files are gone
        $video = $this->assignment->videoWithTrashed ?? $this->assignment->video;
        $clips = $video?->clipsWithTrashed ?? collect();

        return view('components.video-card', [
            'video' => $video,
            'clips' => $clips,
            'previewUrl' => $this->previewUrl($video, $clips),
            'fileSize' => Number::fileSize((int) $video?->bytes),
        ]);
    }

    /**
     * @param Collection<int, Clip> $clips
     */
    private function previewUrl(?Video $video, Collection $clips): ?string
    {
        if ($video?->processing_status === ProcessingStatusEnum::Deleted) {
            return null;
        }

        return $this->getPreviewUrl->handle($clips->first());
    }
}
