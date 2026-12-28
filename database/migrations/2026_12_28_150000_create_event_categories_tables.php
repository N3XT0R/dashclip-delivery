<?php

declare(strict_types=1);

use Database\Seeders\EventCategorySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('event_categories', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name_de', 80);
            $table->string('name_en', 80);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('clip_event_category', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_category_id')->constrained()->cascadeOnDelete();

            $table->unique(['clip_id', 'event_category_id']);
        });

        app(EventCategorySeeder::class)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('clip_event_category');
        Schema::dropIfExists('event_categories');
    }
};
