<?php

declare(strict_types=1);

namespace Tests\Characterization\Filament\Admin\Resources\Assignments\Pages;

use App\Filament\Admin\Resources\Assignments\Pages\ViewAssignment;
use App\Models\Assignment;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

/** Secures rendered usage evidence before the partial becomes a class component (ADR 0020). */
final class UsageReferenceRenderingTest extends DatabaseTestCase
{
    #[DataProvider('evidence')]
    public function testAdminDetailPreservesEvidenceMarkup(
        ?string $reference,
        ?string $videoUrl,
        string $expectedMarkup,
    ): void {
        $this->app->setLocale('en');
        $this->actingAs(User::factory()->admin()->create());
        $assignment = Assignment::factory()->create([
            'usage_reference' => $reference,
            'usage_video_url' => $videoUrl,
        ]);

        $html = Livewire::test(ViewAssignment::class, ['record' => $assignment->getKey()])->html();

        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $evidence = new DOMXPath($document)->query(
            '//div[@*[name()="wire:partial"]="schema-component::infolist.usage_reference"]/div/div',
        );
        $this->assertCount(1, $evidence);
        $markup = $document->saveXML($evidence->item(0));
        $markup = preg_replace('/<!--.*?-->/s', '', $markup);
        $markup = preg_replace(['/>(\s+)/u', '/(\s+)</u'], ['>', '<'], $markup);

        $this->assertSame($expectedMarkup, $markup);
    }

    /** @return iterable<string, array{?string, ?string, string}> */
    public static function evidence(): iterable
    {
        yield 'empty' => [null, null, '<div>—</div>'];
        yield 'text only' => ['Episode <401>', null, '<div><p>Episode &lt;401&gt;</p></div>'];
        yield 'link only' => [
            null,
            'https://example.com/?a=1&b=2',
            '<div><a href="https://example.com/?a=1&amp;b=2"'
                .' target="_blank" rel="noopener noreferrer">Video URL</a></div>',
        ];
        yield 'both escaped' => [
            '<script>alert(1)</script>',
            'https://example.com/?q="x"',
            '<div><p>&lt;script&gt;alert(1)&lt;/script&gt;</p>'
                .'<a href="https://example.com/?q=&quot;x&quot;"'
                .' target="_blank" rel="noopener noreferrer">Video URL</a></div>',
        ];
    }
}
