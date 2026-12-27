<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use DOMDocument;
use App\Constants\Config\PublicWebsiteConfigEntry;
use App\Facades\Cfg;
use App\Models\Channel;
use DOMXPath;
use Tests\DatabaseTestCase;

final class PublicWebsiteTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Channel::query()->update(['show_on_homepage' => false]);
        $this->withHeader('Accept-Language', 'de');
    }

    public function testPublicChannelListUsesDefaultsAndReflectsVisibilityChanges(): void
    {
        $zulu = Channel::factory()->create(['name' => 'Zulu public channel']);
        Channel::factory()->create(['name' => 'Alpha public channel', 'is_video_reception_paused' => true]);
        $this->assertTrue($zulu->fresh()->show_on_homepage);
        $this->get('/')->assertOk()->assertSeeInOrder(['Alpha public channel', 'Zulu public channel']);

        $zulu->update(['show_on_homepage' => false]);
        $this->get('/')->assertOk()->assertDontSee('Zulu public channel');
        $zulu->update(['show_on_homepage' => true]);
        $this->get('/')->assertOk()->assertSee('Zulu public channel');
    }

    public function testPublicChannelSectionIsHiddenWhenNoChannelsAreVisible(): void
    {
        Channel::factory()->create(['name' => 'Private channel', 'show_on_homepage' => false]);
        $this->get('/')->assertOk()
            ->assertDontSee('Private channel')
            ->assertDontSee(__('public.featured_channels'));
    }

    public function testPublicAssetsStayIsolatedAndPanelScriptsSupportBundledImports(): void
    {
        $document = new DOMDocument();
        @$document->loadHTML($this->get('/')->assertOk()->getContent());
        $xpath = new DOMXPath($document);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "/app-")]')->length);
        foreach (['/standard/login', '/admin/login'] as $path) {
            $document = new DOMDocument();
            @$document->loadHTML($this->get($path)->assertOk()->getContent());
            $xpath = new DOMXPath($document);
            $this->assertGreaterThan(0, $xpath->query('//script[contains(@src, "/app-") and @type="module"]')->length);
            $this->assertSame(0, $xpath->query('//script[contains(@src, "/app-") and not(@type="module")]')->length);
            $this->assertSame(0, $xpath->query('//link[contains(@href, "/public-")]')->length);
        }
    }

    public function testHomepageProvidesUploadNavigationAndCuratedChannels(): void
    {
        Channel::factory()->create(['name' => 'Visible_channel', 'youtube_name' => 'visible_channel']);
        Channel::factory()->create(['name' => 'Hidden channel', 'show_on_homepage' => false]);
        $this->withoutVite();
        $response = $this->get('/')->assertOk()
            ->assertSee('Clips hochladen')
            ->assertSee(route('filament.standard.auth.register'), false)
            ->assertSee(route('filament.standard.auth.login'), false);

        $response->assertSee('Visible channel')->assertDontSee('Hidden channel');
        $response->assertSee('href="https://www.youtube.com/@visible_channel"', false);

        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new DOMXPath($document);
        $this->assertSame(1, $document->getElementsByTagName('h1')->length);
        $this->assertSame(0, $xpath->query('//a[contains(@href, "mailto:") or contains(@href, "/gallery")]')->length);
        $this->assertSame(1, $xpath->query('//button[@id="themeToggle" and @aria-label]')->length);
        $this->assertSame(1, $xpath->query('//nav//details/summary')->length);
        foreach ($xpath->query('//a[contains(@href, "#")]') as $anchor) {
            $fragment = parse_url($anchor->getAttribute('href'), PHP_URL_FRAGMENT);
            $this->assertSame(1, $xpath->query('//*[@id="'.$fragment.'"]')->length, $fragment);
        }
    }

    public function testSharedHeaderLanguageOptionsStayConsistentAcrossPublicPages(): void
    {
        $this->withoutVite();

        foreach (['de', 'en'] as $locale) {
            $expectedClasses = [];
            foreach (['/', '/impressum', $locale === 'en' ? '/en/blog' : '/blog'] as $path) {
                $response = $this->withHeader('Accept-Language', $locale)->get($path)->assertOk();
                $document = new DOMDocument();
                @$document->loadHTML($response->getContent());
                $xpath = new DOMXPath($document);
                $this->assertSame(1, $xpath->query('//header')->length);
                $options = $xpath->query('//header//button[@name="locale"] | //header//a[@hreflang]');
                $this->assertCount(2, $options);

                foreach ($options as $option) {
                    $language = $option->getAttribute('lang');
                    $classes = preg_split('/\s+/', trim($option->getAttribute('class')));
                    sort($classes);
                    if ($path === '/') {
                        $expectedClasses[$language] = $classes;
                    }
                    $this->assertSame($expectedClasses[$language], $classes);
                    $this->assertSame($language === $locale, in_array('bg-white/15', $classes, true));
                    $this->assertNotEmpty($option->getAttribute('aria-label'));
                }
            }
        }
    }

    public function testMetadataAndHeroAreStableAndReadyForDiscovery(): void
    {
        $this->withoutVite();
        $document = new DOMDocument();
        @$document->loadHTML($this->get('/?campaign=test')->assertOk()->getContent());
        $xpath = new DOMXPath($document);
        foreach (['//meta[@name="description"]', '//link[@rel="canonical"]', '//meta[@property="og:image"]'] as $query) {
            $this->assertSame(1, $xpath->query($query)->length);
        }
        $this->assertSame(url('/'), $xpath->query('//link[@rel="canonical"]')->item(0)->getAttribute('href'));
        $socialImage = $xpath->query('//meta[@property="og:image"]')->item(0)->getAttribute('content');
        $this->assertStringNotContainsString('?', $socialImage);
        $this->get('/')->assertSee($socialImage, false);
        $this->assertSame(1, $xpath->query('//main//img[@fetchpriority="high" and @loading="eager" and @width and @height and @alt=""]')->length);
        $this->get('/')->assertSee(route('datenschutz'), false)
            ->assertSee('Testinstanz - Nicht zur produktiven Verwendung');
    }

    public function testExplainerVideoIsLoadedFromYoutubeOnlyAfterConsentClick(): void
    {
        $this->withoutVite();
        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$this->get('/')->assertOk()->getContent());
        $xpath = new DOMXPath($document);

        $this->assertSame(0, $xpath->query('//iframe')->length);
        $this->assertSame(0, $xpath->query('//*[@src[contains(., "youtube")]]')->length);
        $embed = $xpath->query('//*[@id="ablauf"]//*[@data-youtube-embed]');
        $this->assertSame(1, $embed->length);
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/AaC218-5BcY?autoplay=1&rel=0',
            $embed->item(0)->getAttribute('data-youtube-embed'),
        );
        $this->assertSame(1, $xpath->query('.//button[@data-youtube-load and @aria-label]', $embed->item(0))->length);
        $this->get(route('datenschutz'))->assertOk()->assertSee('youtube-nocookie.com');
    }

    public function testHelpCenterIsLinkedInHeaderAndFooterOnlyWhenConfigured(): void
    {
        $this->withoutVite();
        $xpathFor = function (): DOMXPath {
            $document = new DOMDocument();
            @$document->loadHTML('<?xml encoding="UTF-8">'.$this->get('/')->assertOk()->getContent());

            return new DOMXPath($document);
        };

        Cfg::set(PublicWebsiteConfigEntry::HELP_CENTER_URL, '', 'default');
        $this->assertSame(0, $xpathFor()->query('//a[text()="Hilfe-Center"]')->length);

        Cfg::set(PublicWebsiteConfigEntry::HELP_CENTER_URL, 'https://help.example.test', 'default');
        $xpath = $xpathFor();
        $this->assertSame(2, $xpath->query('//header//nav//a[@href="https://help.example.test" and text()="Hilfe-Center"]')->length);
        $this->assertSame(1, $xpath->query('//footer//a[@href="https://help.example.test" and text()="Hilfe-Center"]')->length);
        $this->assertSame(1, $xpath->query('//header//nav/div/a[text()="Blog"]/following-sibling::a[1][text()="Hilfe-Center"]')->length);
    }
}
