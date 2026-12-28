<?php

declare(strict_types=1);

use App\Constants\Config\UploadHintConfigEntry;
use App\Models\Config;
use App\Models\Config\Category;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    private const array ENTRIES = [
        UploadHintConfigEntry::MIN_SECONDS => UploadHintConfigEntry::DEFAULT_MIN_SECONDS,
        UploadHintConfigEntry::MAX_SECONDS => UploadHintConfigEntry::DEFAULT_MAX_SECONDS,
        UploadHintConfigEntry::MIN_RESOLUTION => UploadHintConfigEntry::DEFAULT_MIN_RESOLUTION,
    ];

    public function up(): void
    {
        $categoryId = Category::query()->where('slug', 'default')->value('id');
        foreach (self::ENTRIES as $key => $value) {
            Config::query()->firstOrCreate(
                ['key' => $key, 'config_category_id' => $categoryId],
                ['value' => $value, 'cast_type' => 'int', 'is_visible' => true],
            );
        }
    }

    public function down(): void
    {
        Config::query()->whereIn('key', array_keys(self::ENTRIES))->delete();
    }
};
