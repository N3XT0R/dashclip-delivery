<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('channels', static function (Blueprint $table): void {
            $table->unsignedInteger('min_clip_seconds')->nullable();
            $table->unsignedInteger('max_clip_seconds')->nullable();
        });

        Schema::create('channel_event_category', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_category_id')->constrained()->cascadeOnDelete();
            $table->string('interest', 20);

            $table->unique(['channel_id', 'event_category_id', 'interest'], 'channel_event_category_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_event_category');
        Schema::table('channels', static function (Blueprint $table): void {
            $table->dropColumn(['min_clip_seconds', 'max_clip_seconds']);
        });
    }
};
