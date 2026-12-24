<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('exports', static function (Blueprint $table): void {
            $table->unsignedBigInteger('offer_channel_id')->nullable();
            $table->json('offer_assignment_ids')->nullable();
            $table->index(['user_id', 'offer_channel_id', 'created_at'], 'offer_downloads_index');
        });
    }

    public function down(): void
    {
        Schema::table('exports', static function (Blueprint $table): void {
            $table->dropIndex('offer_downloads_index');
            $table->dropColumn(['offer_channel_id', 'offer_assignment_ids']);
        });
    }
};
