<?php

declare(strict_types=1);

namespace App\Filament\Standard\Resources\VideoResource\Concerns;

use App\DTO\Video\UploadHintDto;
use App\Services\Video\Quality\UploadHintService;
use App\Services\Video\Quality\VideoFileInfoService;
use Carbon\CarbonInterval;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;

/**
 * Shows length, resolution and frame rate of the picked file together with hints how to improve
 * the chances of the upload. Submitting is always possible.
 *
 * @property array<string, mixed> $data
 */
trait ShowsUploadHints
{
    public ?int $uploadWidth = null;

    public ?int $uploadHeight = null;

    public ?float $uploadFramesPerSecond = null;

    protected function getUploadHintsComponent(): View
    {
        return View::make('filament.forms.components.upload-hints')
            ->viewData(fn (Get $get): array => [
                'facts' => $this->uploadFacts((int) $get('clip.duration')),
                'hints' => $this->uploadHints($get),
            ])
            ->visible(fn (Get $get): bool => (int) $get('clip.duration') > 0)
            ->columnSpanFull();
    }

    /** Read the technical facts once the upload is complete; an unreadable file shows none. */
    protected function readUploadedFile(): void
    {
        $file = $this->uploadedVideoFile();
        $info = $file === null ? null : app(VideoFileInfoService::class)->read($file->getRealPath());

        $this->uploadWidth = $info?->width;
        $this->uploadHeight = $info?->height;
        $this->uploadFramesPerSecond = $info?->framesPerSecond;
    }

    /**
     * @return array<string, string> value by label
     */
    private function uploadFacts(int $duration): array
    {
        return array_filter([
            __('upload_hints.facts.duration') => CarbonInterval::seconds($duration)->cascade()->forHumans(short: true),
            __('upload_hints.facts.resolution') => $this->uploadWidth === null
                ? null
                : $this->uploadWidth . ' × ' . $this->uploadHeight,
            __('upload_hints.facts.frame_rate') => $this->uploadFramesPerSecond === null
                ? null
                : __('upload_hints.facts.fps', ['fps' => round($this->uploadFramesPerSecond)]),
        ]);
    }

    /**
     * @return list<UploadHintDto>
     */
    private function uploadHints(Get $get): array
    {
        return app(UploadHintService::class)->hints(
            (int) $get('clip.duration'),
            static::toSeconds((string) $get('clip.end_sec')) - static::toSeconds((string) $get('clip.start_sec')),
            $this->uploadWidth === null ? null : min($this->uploadWidth, (int) $this->uploadHeight),
            $get('clip.note'),
        );
    }
}
