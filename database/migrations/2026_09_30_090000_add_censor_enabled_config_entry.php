<?php

declare(strict_types=1);

use App\Constants\Config\CensorConfigEntry;
use Database\Seeders\CensorConfigSeeder;
use Illuminate\Database\Migrations\Migration;
use Database\Seeders\CensorConfigRollbackSeeder;

/**
 * Adds the switch that turns the blurring on and off without a deployment.
 */
return new class () extends Migration {
    public function up(): void
    {
        app(CensorConfigSeeder::class)->run();
    }

    public function down(): void
    {
        app(CensorConfigRollbackSeeder::class)->run(CensorConfigEntry::ENABLED);
    }
};
