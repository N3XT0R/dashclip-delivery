<?php

declare(strict_types=1);

namespace Tests\Integration\Seeders;

use App\Constants\Config\PublicWebsiteConfigEntry;
use App\Models\Config;
use Database\Seeders\PublicWebsiteConfigSeeder;
use Illuminate\Database\Eloquent\Builder;
use Tests\DatabaseTestCase;

final class PublicWebsiteConfigSeederTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::query()->where('key', PublicWebsiteConfigEntry::HELP_CENTER_URL)->delete();
    }

    public function testCreatesTheHelpCenterAddressPresetToTheDashClipHelpCenter(): void
    {
        $this->seed(PublicWebsiteConfigSeeder::class);

        $entry = $this->helpCenterEntries()->sole();
        self::assertSame('https://help.dashclip-delivery.net', $entry->value);
        self::assertSame('string', $entry->cast_type);
        self::assertTrue($entry->is_visible);
        self::assertSame('default', $entry->category->slug);
    }

    public function testKeepsAnAddressAnAdminChangedAndCreatesNoDuplicate(): void
    {
        $this->seed(PublicWebsiteConfigSeeder::class);
        $this->helpCenterEntries()->sole()->update(['value' => '']);

        $this->seed(PublicWebsiteConfigSeeder::class);

        self::assertSame('', $this->helpCenterEntries()->sole()->value);
    }

    public function testLeavesOtherSettingsUntouched(): void
    {
        $before = $this->otherSettings();

        $this->seed(PublicWebsiteConfigSeeder::class);

        self::assertNotEmpty($before);
        self::assertSame($before, $this->otherSettings());
    }

    /** @return list<array<string, mixed>> */
    private function otherSettings(): array
    {
        return Config::query()
            ->where('key', '!=', PublicWebsiteConfigEntry::HELP_CENTER_URL)
            ->orderBy('id')
            ->get()
            ->map(static fn (Config $config): array => $config->getAttributes())
            ->all();
    }

    /** @return Builder<Config> */
    private function helpCenterEntries(): Builder
    {
        return Config::query()->where('key', PublicWebsiteConfigEntry::HELP_CENTER_URL);
    }
}
