<?php

declare(strict_types=1);

use App\Constants\Config\DefaultConfigEntry;
use App\Models\Config;
use App\Models\Config\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('channels', static function (Blueprint $table): void {
            $table->timestamp('offer_reminder_sent_at')->nullable();
        });

        Config::query()->firstOrCreate(
            [
                'key' => DefaultConfigEntry::OFFER_REMINDER_HOURS,
                'config_category_id' => Category::query()->where('slug', 'default')->value('id'),
            ],
            ['value' => 48, 'cast_type' => 'int', 'is_visible' => true],
        );
    }

    public function down(): void
    {
        Config::query()->where('key', DefaultConfigEntry::OFFER_REMINDER_HOURS)->delete();

        Schema::table('channels', static function (Blueprint $table): void {
            $table->dropColumn('offer_reminder_sent_at');
        });
    }
};
