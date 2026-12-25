<?php

declare(strict_types=1);

namespace Tests\Characterization\Filament\Standard\Pages\MyOffers\Table;

use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Clip;
use App\Models\Video;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;

/**
 * Pins the shared preview markup before the Filament view starts using preloaded clips.
 */
final class VideoPreviewTest extends DatabaseTestCase
{
    public function testArchivedOfferPlaysTheFirstStoredClip(): void
    {
        $video = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]);
        $offer = Assignment::factory()->forVideo($video)->create();
        Clip::factory()->forVideo($video)->create(['preview_disk' => 'public', 'preview_path' => 'first.mp4']);
        Clip::factory()->forVideo($video)->create(['preview_disk' => 'public', 'preview_path' => 'second.mp4']);
        $video->delete();

        $url = Storage::disk('public')->url('first.mp4');
        self::assertSame(
            '<div > <video controls preload="none" playsinline width="100%"> <source src="' . $url . '" type="video/mp4"> '
            . 'Your browser does not support the video tag. </video> </div>',
            $this->preview($offer->fresh())
        );
    }

    public function testProcessingVideoPollsWhileShowingThePlaceholder(): void
    {
        $video = Video::factory()->create(['processing_status' => ProcessingStatusEnum::Running]);

        self::assertSame(
            '<div wire:poll.5s > <img src="' . asset('images/status/no_preview.jpg') . '" alt="'
            . e(__('general.messages.no_preview_available')) . '" class="rounded" > </div>',
            $this->preview($video)
        );
    }

    private function preview(Assignment|Video $record): string
    {
        $html = view('filament.forms.components.video-preview', ['record' => $record])->render();

        return preg_replace('/\s+/', ' ', trim($html));
    }
}
