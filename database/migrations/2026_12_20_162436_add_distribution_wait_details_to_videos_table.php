<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('videos', static function (Blueprint $table): void {
            $table->string('distribution_wait_reason', 32)->nullable();
            $table->dateTime('distribution_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('videos', static function (Blueprint $table): void {
            $table->dropColumn(['distribution_wait_reason', 'distribution_checked_at']);
        });
    }
};
