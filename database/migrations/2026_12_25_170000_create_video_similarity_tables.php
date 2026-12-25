<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('video_fingerprints', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('video_id')->unique()->constrained()->cascadeOnDelete();
            // one 64-bit perceptual hash per sampled frame, as hex strings
            $table->json('frames');
            $table->unsignedInteger('duration_ms');
            $table->timestamps();
        });

        Schema::create('video_similarity_matches', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('similar_video_id')->constrained('videos')->cascadeOnDelete();
            $table->decimal('score', 4, 3);
            $table->string('status', 16);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['video_id', 'similar_video_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_similarity_matches');
        Schema::dropIfExists('video_fingerprints');
    }
};
