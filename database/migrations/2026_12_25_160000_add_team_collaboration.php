<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('teams', static function (Blueprint $table): void {
            // Name channels see for every member's upload; empty keeps each member's own name.
            $table->string('display_name')->nullable()->after('name');
            $table->boolean('use_shared_name')->default(true)->after('display_name');
        });

        Schema::create('team_invitations', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token_hash', 64)->unique();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['team_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invitations');

        Schema::table('teams', static function (Blueprint $table): void {
            $table->dropColumn(['display_name', 'use_shared_name']);
        });
    }
};
