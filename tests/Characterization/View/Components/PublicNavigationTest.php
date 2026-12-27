<?php

declare(strict_types=1);

namespace Tests\Characterization\View\Components;

use App\Services\Contracts\ConfigServiceInterface;
use Illuminate\Support\Facades\Blade;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pins the rendered public header before its link list moves from the view into a component class.
 */
final class PublicNavigationTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return [
            'german' => ['de'],
            'english' => ['en'],
        ];
    }

    #[DataProvider('locales')]
    public function testRendersThePublicHeader(string $locale): void
    {
        $settings = Mockery::mock(ConfigServiceInterface::class);
        $settings->shouldReceive('get')->andReturn('');
        $this->app->instance(ConfigServiceInterface::class, $settings);
        $this->app->setLocale($locale);

        $html = preg_replace('/\s+/', ' ', trim(Blade::render('<x-public.navigation />')));

        $path = base_path("tests/Fixtures/public-navigation/{$locale}.html");
        self::assertFileExists($path);
        self::assertSame(trim((string) file_get_contents($path)), $html);
    }
}
