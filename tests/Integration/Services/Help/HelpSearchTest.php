<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Help;

use App\DTO\Help\HelpSearchHitDto;
use App\Exceptions\Help\HelpSyncFailedException;
use App\Models\HelpSection;
use App\Models\PostTranslation;
use App\Services\Help\HelpSearchService;
use App\Services\Help\HelpSyncService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\DatabaseTestCase;

final class HelpSearchTest extends DatabaseTestCase
{
    private const string TEXT = <<<'TEXT'
        ---
        url: https://help.example.test/upload-video.md
        description: >-
          Kurz erklärt.
        ---

        # Video hochladen

        Vor dem **Upload** lesen.

        ## 1. So lädst du hoch

        1. Klicke auf [Hochladen](/upload).

        > \[!WARNING] Achtung
        > Nur eigene Videos.

        ```csv
        ## keine Überschrift
        ```

        ### Notiz

        | Feld | Inhalt |
        |---|---|
        | Notiz | 100% wichtig |

        ### Notiz

        ::: danger Titel
        Zweite Notiz
        :::

        ---

        ---
        url: https://help.example.test/en/index.md
        ---

        # Help

        Upload and offers.

        ---

        ---
        url: https://other.example.test/page.md
        ---

        # Foreign

        Upload elsewhere.
        TEXT;

    private HelpSearchService $search;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.help.url' => 'https://help.example.test']);
        $this->search = $this->app->make(HelpSearchService::class);
    }

    public function testCopiesTheSectionsWithTheirAnchors(): void
    {
        $this->sync();

        self::assertSame([
            ['de', 'https://help.example.test/upload-video', 'Video hochladen', 'Vor dem Upload lesen.'],
            [
                'de',
                'https://help.example.test/upload-video#_1-so-ladst-du-hoch',
                '1. So lädst du hoch',
                'Klicke auf Hochladen. Achtung Nur eigene Videos. ## keine Überschrift',
            ],
            [
                'de',
                'https://help.example.test/upload-video#notiz',
                'Notiz',
                'Feld Inhalt Notiz 100% wichtig',
            ],
            ['de', 'https://help.example.test/upload-video#notiz-1', 'Notiz', 'Zweite Notiz'],
            ['en', 'https://help.example.test/en/', 'Help', 'Upload and offers.'],
        ], HelpSection::query()->orderBy('id')->get()
            ->map(static fn (HelpSection $section): array => [
                $section->locale,
                $section->url,
                $section->heading,
                $section->content,
            ])->all());
    }

    public function testFindsSectionsInTheLanguageOfTheUserHeadingsFirst(): void
    {
        $this->sync();
        PostTranslation::query()->delete();

        self::assertSame(
            ['https://help.example.test/upload-video#notiz', 'https://help.example.test/upload-video#notiz-1'],
            $this->urls('notiz', 'de'),
        );
        self::assertSame(['https://help.example.test/en/'], $this->urls('upload offers', 'en'));
        self::assertSame(['https://help.example.test/upload-video#notiz'], $this->urls('100%', 'de'));
        self::assertSame([], $this->urls('0_%', 'de'));
        self::assertSame([], $this->urls('up', 'en'));
    }

    public function testBlogArticlesFollowTheHelp(): void
    {
        $post = PostTranslation::factory()->published()->create(['locale' => 'en', 'title' => 'Dashcam in winter']);

        $hit = collect($this->search->search($post->title, 'en'))
            ->first(static fn (HelpSearchHitDto $hit): bool => $hit->title === $post->title);

        self::assertSame(route('blog.en.show', ['slug' => $post->slug]), $hit?->url);
    }

    public function testAnUnusableAnswerKeepsThePreviousTexts(): void
    {
        $this->sync();
        $count = HelpSection::query()->count();

        foreach ([Http::response('down', 503), Http::response('<html></html>')] as $answer) {
            $this->swapHttp($answer);
            $this->artisan('help:sync')
                ->expectsOutputToContain('The previous texts stay searchable.')
                ->assertFailed();
        }
        self::assertSame($count, HelpSection::query()->count());

        $this->swapHttp(static fn () => throw new ConnectionException('timeout'));
        $this->expectException(HelpSyncFailedException::class);
        $this->app->make(HelpSyncService::class)->sync();
    }

    private function sync(): void
    {
        $this->swapHttp(Http::response(self::TEXT));
        $this->artisan('help:sync')->expectsOutput('Copied 5 help section(s).')->assertSuccessful();
    }

    private function swapHttp(mixed $answer): void
    {
        Http::swap(new Factory());
        Http::preventStrayRequests();
        Http::fake(['https://help.example.test/llms-full.txt' => $answer]);
    }

    /**
     * @return list<string>
     */
    private function urls(string $term, string $locale): array
    {
        return array_map(
            static fn (HelpSearchHitDto $hit): string => $hit->url,
            $this->search->search($term, $locale),
        );
    }
}
