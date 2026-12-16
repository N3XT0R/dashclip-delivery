<?php

declare(strict_types=1);

use Database\Seeders\CensorConfigSeeder;
use Illuminate\Database\Migrations\Migration;
use Database\Seeders\CensorConfigRollbackSeeder;

return new class () extends Migration {
    /** Create the editable category and import existing installation values once. */
    public function up(): void
    {
        app(CensorConfigSeeder::class)->run();
    }

    /** Remove only this category and its processing settings. */
    public function down(): void
    {
        app(CensorConfigRollbackSeeder::class)->run();
    }
};
