<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Video;

use App\Constants\Config\UploadHintConfigEntry;
use App\DTO\Video\UploadHintDto;
use App\Enum\Blog\PostStatusEnum;
use App\Facades\Cfg;
use App\Models\PostTranslation;
use App\Services\Video\Quality\UploadHintService;
use Tests\DatabaseTestCase;

final class UploadHintServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('en');
    }

    public function testAGoodUploadGetsNoHints(): void
    {
        self::assertSame([], $this->texts(600, 30, 1080, 'A deer crosses the road.'));
        self::assertSame([], $this->texts(180, 180, null, 'A deer crosses the road.'));
    }

    public function testEachWeaknessIsExplained(): void
    {
        $texts = $this->texts(181, 181, 480, ' ');

        self::assertCount(3, $texts);
        self::assertStringContainsString('longer than 3 minutes', $texts[0]);
        self::assertStringContainsString('only 480 lines, at least 720', $texts[1]);
        self::assertStringContainsString('Your note is empty', $texts[2]);
        self::assertStringContainsString('shorter than 5 seconds', $this->texts(60, 4, 1080, 'Note')[0]);
    }

    public function testAdministratorsAdjustOrSwitchOffTheThresholds(): void
    {
        Cfg::set(UploadHintConfigEntry::MAX_SECONDS, 60, 'default', 'int');
        Cfg::set(UploadHintConfigEntry::MIN_RESOLUTION, 1080, 'default', 'int');
        self::assertCount(2, $this->texts(61, 61, 720, 'Note'));

        foreach (
            [
                UploadHintConfigEntry::MAX_SECONDS,
                UploadHintConfigEntry::MIN_SECONDS,
                UploadHintConfigEntry::MIN_RESOLUTION,
            ] as $key
        ) {
            Cfg::set($key, 0, 'default', 'int');
        }
        self::assertSame([], $this->texts(9000, 9000, 90, 'Note'));
        self::assertSame([], $this->texts(9000, 1, 90, 'Note'));
    }

    public function testLinksOnlyPublishedGuidesInTheLanguageOfTheUser(): void
    {
        PostTranslation::factory()->create([
            'locale' => 'de',
            'slug' => 'die-beschreibung-schreiben',
            'status' => PostStatusEnum::PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        self::assertNull($this->hints(60, 30, 1080, null)[0]->guideUrl);

        $this->app->setLocale('de');
        self::assertStringEndsWith(
            '/blog/die-beschreibung-schreiben',
            (string) $this->hints(60, 30, 1080, null)[0]->guideUrl,
        );
    }

    /**
     * @return list<string>
     */
    private function texts(int $duration, int $selected, ?int $resolution, ?string $note): array
    {
        return array_map(
            static fn (UploadHintDto $hint): string => $hint->text,
            $this->hints($duration, $selected, $resolution, $note),
        );
    }

    /**
     * @return list<UploadHintDto>
     */
    private function hints(int $duration, int $selected, ?int $resolution, ?string $note): array
    {
        return $this->app->make(UploadHintService::class)->hints($duration, $selected, $resolution, $note);
    }
}
