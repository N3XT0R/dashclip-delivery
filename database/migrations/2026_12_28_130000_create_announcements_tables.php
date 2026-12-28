<?php

declare(strict_types=1);

use App\Constants\Config\DefaultConfigEntry;
use App\Models\Config;
use App\Models\Config\Category;
use Database\Seeders\AnnouncementPermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('announcements', static function (Blueprint $table): void {
            $table->id();
            $table->string('text_de', 500);
            $table->string('text_en', 500);
            $table->string('link_url_de', 2048)->nullable();
            $table->string('link_url_en', 2048)->nullable();
            $table->string('level', 20);
            $table->string('audience', 30);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create('announcement_dismissals', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['announcement_id', 'user_id']);
        });

        Config::query()->firstOrCreate(
            [
                'key' => DefaultConfigEntry::ANNOUNCE_RELEASES,
                'config_category_id' => Category::query()->where('slug', 'default')->value('id'),
            ],
            ['value' => false, 'cast_type' => 'bool', 'is_visible' => true],
        );

        app(AnnouncementPermissionSeeder::class)->run();
    }

    public function down(): void
    {
        Config::query()->where('key', DefaultConfigEntry::ANNOUNCE_RELEASES)->delete();
        Schema::dropIfExists('announcement_dismissals');
        Schema::dropIfExists('announcements');
    }
};
