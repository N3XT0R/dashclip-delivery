<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /** Existing usage references stay hidden from submitters until a channel shares them. */
    public function up(): void
    {
        Schema::table('assignments', static function (Blueprint $table): void {
            $table->timestamp('usage_shared_at')->nullable();
        });
        Schema::table('channels', static function (Blueprint $table): void {
            $table->boolean('share_usage_by_default')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('assignments', static function (Blueprint $table): void {
            $table->dropColumn('usage_shared_at');
        });
        Schema::table('channels', static function (Blueprint $table): void {
            $table->dropColumn('share_usage_by_default');
        });
    }
};
