<?php

declare(strict_types=1);

use App\Constants\Config\PublicWebsiteConfigEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Add the address of the external help center that the public website links to.
     */
    public function up(): void
    {
        $timestamp = Carbon::now()->format('Y-m-d H:i:s');

        DB::table('configs')->insertOrIgnore([
            'key' => PublicWebsiteConfigEntry::HELP_CENTER_URL,
            'value' => 'https://help.dashclip-delivery.net',
            'cast_type' => 'string',
            'is_visible' => 1,
            'config_category_id' => DB::table('config_categories')->where('slug', 'default')->value('id'),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }

    public function down(): void
    {
        DB::table('configs')->where('key', PublicWebsiteConfigEntry::HELP_CENTER_URL)->delete();
    }
};
