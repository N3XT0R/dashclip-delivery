<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Filament;

use App\Application\Clips\GetPreviewUrl;
use App\Enum\ProcessingStatusEnum;
use App\Models\Clip;
use App\Models\Video;
use App\View\Components\Filament\VideoPreview;
use Tests\TestCase;

final class VideoPreviewTest extends TestCase
{
    public function testClipWithoutPreviewStopsPollingAfterFailure(): void
    {
        $video = new Video();
        $video->processing_status = ProcessingStatusEnum::Failed;
        $video->setRelation('clipsWithTrashed', collect());
        $clip = new Clip()->setRelation('video', $video);

        $view = new VideoPreview(new GetPreviewUrl(), $clip)->render();

        self::assertSame('components.filament.video-preview', $view->name());
        self::assertSame(['previewUrl' => null, 'shouldPoll' => false], $view->getData());
    }

    public function testPurgedVideoIgnoresAStoredPreviewPath(): void
    {
        $video = new Video();
        $video->processing_status = ProcessingStatusEnum::Deleted;
        $clip = new Clip(['preview_disk' => 'public', 'preview_path' => 'removed.mp4']);
        $video->setRelation('clipsWithTrashed', collect([$clip]));

        $view = new VideoPreview(new GetPreviewUrl(), $video)->render();

        self::assertSame(['previewUrl' => null, 'shouldPoll' => false], $view->getData());
    }
}
