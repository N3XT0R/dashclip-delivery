<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Constants\Config\PublicWebsiteConfigEntry;
use App\Models\Config;
use App\Models\Config\Category;
use Illuminate\Database\Seeder;

/**
 * Adds the settings of the public website to the default configuration category.
 */
class PublicWebsiteConfigSeeder extends Seeder
{
    private const string DEFAULT_HELP_CENTER_URL = 'https://help.dashclip-delivery.net';

    /**
     * Create the help center address preset to the DashClip help center.
     *
     * An existing entry is left as it is, so a repeated run never overwrites an address an admin
     * changed or cleared.
     */
    public function run(): void
    {
        Config::query()->firstOrCreate(
            [
                'key' => PublicWebsiteConfigEntry::HELP_CENTER_URL,
                'config_category_id' => Category::query()->where('slug', 'default')->value('id'),
            ],
            [
                'value' => self::DEFAULT_HELP_CENTER_URL,
                'cast_type' => 'string',
                'is_visible' => true,
            ],
        );
    }
}
