<?php

declare(strict_types=1);

namespace App\View\Components\Filament;

use App\Application\Clips\GetPreviewUrl;
use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Clip;
use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class VideoPreview extends Component
{
    public function __construct(
        private readonly GetPreviewUrl $getPreviewUrl,
        private readonly Assignment|Clip|Video|null $record,
    ) {
    }

    /**
     * Keep archived previews playable until the files are purged and poll only while processing.
     */
    public function render(): View
    {
        $video = match (true) {
            $this->record instanceof Assignment => $this->record->videoWithTrashed ?? $this->record->video,
            $this->record instanceof Clip => $this->record->video,
            default => $this->record,
        };
        $previewUrl = $this->previewUrl($video);

        return view('components.filament.video-preview', [
            'previewUrl' => $previewUrl,
            'shouldPoll' => $video !== null && !$previewUrl && !in_array($video->processing_status, [
                ProcessingStatusEnum::Completed,
                ProcessingStatusEnum::Failed,
                ProcessingStatusEnum::Deleted,
            ], true),
        ]);
    }

    private function previewUrl(?Video $video): ?string
    {
        if ($video === null || $video->processing_status === ProcessingStatusEnum::Deleted) {
            return null;
        }

        $clip = $video->relationLoaded('clipsWithTrashed')
            ? $video->clipsWithTrashed->first()
            : $video->clipsWithTrashed()->first();

        return $this->getPreviewUrl->handle($clip);
    }
}
