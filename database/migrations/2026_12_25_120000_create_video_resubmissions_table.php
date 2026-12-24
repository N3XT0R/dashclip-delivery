<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('video_resubmissions', static function (Blueprint $table): void {
            $table->id();
            // A video can be resubmitted once.
            $table->foreignId('video_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // When the distribution ended before the resubmission, so the history keeps it.
            $table->timestamp('finished_at')->nullable();
            // Set by the first new offer; until then the video stays in the distribution pool.
            $table->timestamp('offered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_resubmissions');
    }
};
