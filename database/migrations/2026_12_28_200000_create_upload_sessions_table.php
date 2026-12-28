<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('upload_sessions', static function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // set once the file is complete; the session then only answers status requests
            $table->foreignId('video_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            // SHA-256 the client announced; a repeated attempt finds its session with it
            $table->char('hash', 64)->nullable();
            $table->unsignedBigInteger('total_bytes');
            $table->unsignedBigInteger('received_bytes')->default(0);
            $table->unsignedInteger('start_sec');
            $table->unsignedInteger('end_sec');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->index(['user_id', 'hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upload_sessions');
    }
};
