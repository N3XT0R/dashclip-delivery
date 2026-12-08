<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('assignments', static function (Blueprint $table): void {
            $table->string('usage_reference', 255)->nullable();
            $table->string('usage_video_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', static function (Blueprint $table): void {
            $table->dropColumn(['usage_reference', 'usage_video_url']);
        });
    }
};
