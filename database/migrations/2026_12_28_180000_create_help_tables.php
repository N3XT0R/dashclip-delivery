<?php

declare(strict_types=1);

use Database\Seeders\HelpLinkPermissionSeeder;
use Database\Seeders\HelpLinkSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('help_links', static function (Blueprint $table): void {
            $table->id();
            $table->string('title_de');
            $table->string('title_en');
            $table->string('url_de', 2048);
            $table->string('url_en', 2048);
            $table->json('pages');
            $table->timestamp('new_until')->nullable();
            $table->timestamps();
        });

        Schema::create('help_link_dismissals', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('help_link_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['help_link_id', 'user_id']);
        });

        Schema::create('help_sections', static function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 5)->index();
            $table->string('url', 2048);
            $table->string('page_title');
            $table->string('heading');
            $table->text('content');
        });

        app(HelpLinkPermissionSeeder::class)->run();
        app(HelpLinkSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('help_sections');
        Schema::dropIfExists('help_link_dismissals');
        Schema::dropIfExists('help_links');
    }
};
