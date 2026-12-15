<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table): void {
            $table->unsignedBigInteger('delivery_revision')->default(0);
        });
        Schema::table('exports', function (Blueprint $table): void {
            $table->json('video_versions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exports', function (Blueprint $table): void {
            $table->dropColumn('video_versions');
        });
        Schema::table('videos', function (Blueprint $table): void {
            $table->dropColumn('delivery_revision');
        });
    }
};
