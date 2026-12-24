<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components;

use App\Application\Clips\GetPreviewUrl;
use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Clip;
use App\Models\Video;
use App\View\Components\VideoCard;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class VideoCardTest extends TestCase
{
    public function testPreparesTheCardFromThePreloadedVideoAndClips(): void
    {
        $clips = collect([new Clip(['preview_disk' => 'public', 'preview_path' => 'previews/first.mp4'])]);
        $video = new Video(['bytes' => 2_097_152, 'processing_status' => ProcessingStatusEnum::Completed]);
        $video->setRelation('clipsWithTrashed', $clips);
        $assignment = new Assignment();
        $assignment->setRelation('videoWithTrashed', $video);

        $view = $this->card($assignment)->render();

        self::assertSame('components.video-card', $view->name());
        self::assertSame($video, $view->getData()['video']);
        self::assertSame($clips, $view->getData()['clips']);
        self::assertSame(Storage::disk('public')->url('previews/first.mp4'), $view->getData()['previewUrl']);
        self::assertSame('2 MB', $view->getData()['fileSize']);
    }

    public function testVideoMarkedAsDeletedHasNoPreview(): void
    {
        $video = new Video(['processing_status' => ProcessingStatusEnum::Deleted]);
        $video->setRelation('clipsWithTrashed', collect([
            new Clip(['preview_disk' => 'public', 'preview_path' => 'previews/first.mp4']),
        ]));
        $assignment = new Assignment();
        $assignment->setRelation('videoWithTrashed', $video);

        self::assertNull($this->card($assignment)->render()->getData()['previewUrl']);
    }

    public function testFallsBackToTheRegularVideoRelation(): void
    {
        $video = new Video(['processing_status' => ProcessingStatusEnum::Completed]);
        $video->setRelation('clipsWithTrashed', collect());
        $assignment = new Assignment();
        $assignment->setRelation('videoWithTrashed', null);
        $assignment->setRelation('video', $video);

        $data = $this->card($assignment)->render()->getData();

        self::assertSame($video, $data['video']);
        self::assertNull($data['previewUrl']);
    }

    private function card(Assignment $assignment): VideoCard
    {
        return new VideoCard($assignment, $this->app->make(GetPreviewUrl::class));
    }
}
