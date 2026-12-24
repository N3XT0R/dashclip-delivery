<?php

declare(strict_types=1);

namespace Tests\Characterization\View\Components;

use App\Application\Clips\GetPreviewUrl;
use App\Enum\ProcessingStatusEnum;
use App\Models\Assignment;
use App\Models\Clip;
use App\Models\Video;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

/**
 * Pins the rendered offer card before its data preparation moves from the view into the component class.
 */
final class VideoCardTest extends DatabaseTestCase
{
    /** @return array<string, array{string, ProcessingStatusEnum, bool}> */
    public static function cards(): array
    {
        return [
            'completed video' => ['completed', ProcessingStatusEnum::Completed, false],
            'video marked as deleted' => ['marked-deleted', ProcessingStatusEnum::Deleted, false],
            'soft deleted video' => ['soft-deleted', ProcessingStatusEnum::Completed, true],
        ];
    }

    #[DataProvider('cards')]
    public function testRendersTheOfferCard(string $fixture, ProcessingStatusEnum $status, bool $trashed): void
    {
        $video = Video::factory()->create([
            'original_name' => 'dashcam.mp4',
            'bytes' => 3_145_728,
            'processing_status' => $status,
        ]);
        $first = Clip::factory()->forVideo($video)->create([
            'preview_path' => 'previews/first.mp4',
            'role' => 'front',
            'start_sec' => 5,
            'end_sec' => 75,
            'submitted_by' => 'Uploader',
            'note' => 'Close call',
        ]);
        Clip::factory()->forVideo($video)->create([
            'role' => null, 'start_sec' => null, 'end_sec' => null, 'submitted_by' => null, 'note' => null,
        ]);
        $assignment = Assignment::factory()->forVideo($video)->create(['id' => 987654]);
        if ($trashed) {
            $video->delete();
        }
        $assignment = $assignment->fresh();
        $assignment->temp_url = 'https://example.test/download';

        $html = Blade::render('<x-video-card :assignment="$assignment" />', ['assignment' => $assignment]);

        $previewUrl = (string) $this->app->make(GetPreviewUrl::class)->handle($first);
        $normalized = str_replace(
            [(string) $assignment->getKey(), $previewUrl !== '' ? $previewUrl : '{none}'],
            ['{assignment}', '{preview}'],
            preg_replace('/\s+/', ' ', trim($html)),
        );
        $path = base_path("tests/Fixtures/video-card/{$fixture}.html");
        self::assertFileExists($path);
        self::assertSame(trim((string) file_get_contents($path)), $normalized);
    }
}
