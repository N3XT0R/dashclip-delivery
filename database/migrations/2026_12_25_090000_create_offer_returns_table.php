<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('offer_returns', static function (Blueprint $table): void {
            $table->id();
            // One row per return, so a reason stays with its round when the offer is opened again.
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('offer_round');
            $table->string('reason', 32)->nullable();
            $table->timestamps();
            $table->index(['created_at', 'channel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_returns');
    }
};
