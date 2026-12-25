<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Filament;

use App\Models\Assignment;
use App\View\Components\Filament\AssignmentUsageReference;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AssignmentUsageReferenceTest extends TestCase
{
    #[DataProvider('evidence')]
    public function testRenderProvidesTheNamedViewAndExplicitEvidence(?string $reference, ?string $videoUrl): void
    {
        $assignment = Assignment::factory()->make([
            'video_id' => null,
            'channel_id' => null,
            'batch_id' => null,
            'usage_reference' => $reference,
            'usage_video_url' => $videoUrl,
        ]);

        $view = new AssignmentUsageReference($assignment)->render();

        $this->assertSame('components.filament.assignment-usage-reference', $view->name());
        $this->assertSame(['reference' => $reference, 'videoUrl' => $videoUrl], $view->getData());
    }

    /** @return iterable<string, array{?string, ?string}> */
    public static function evidence(): iterable
    {
        yield 'empty' => [null, null];
        yield 'text only' => ['Episode 401', null];
        yield 'link only' => [null, 'https://example.com/video'];
        yield 'both' => ['Episode 401', 'https://example.com/video'];
    }
}
