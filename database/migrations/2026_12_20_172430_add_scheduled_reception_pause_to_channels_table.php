<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('channels', static function (Blueprint $table): void {
            $table->dateTime('reception_pause_starts_at')->nullable();
            $table->dateTime('reception_pause_ends_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('channels', static function (Blueprint $table): void {
            $table->dropColumn(['reception_pause_starts_at', 'reception_pause_ends_at']);
        });
    }
};
