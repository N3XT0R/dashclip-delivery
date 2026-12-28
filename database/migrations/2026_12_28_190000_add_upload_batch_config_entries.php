<?php

declare(strict_types=1);

use App\Constants\Config\UploadBatchConfigEntry;
use App\Models\Config;
use App\Models\Config\Category;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    private const array ENTRIES = [
        UploadBatchConfigEntry::MAX_FILES => UploadBatchConfigEntry::DEFAULT_MAX_FILES,
        UploadBatchConfigEntry::MAX_MEGABYTES => UploadBatchConfigEntry::DEFAULT_MAX_MEGABYTES,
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
