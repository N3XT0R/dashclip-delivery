<?php

declare(strict_types=1);

use Database\Seeders\PublicWebsiteConfigSeeder;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    /**
     * Add the address of the external help center that the public website links to.
     */
    public function up(): void
    {
        app(PublicWebsiteConfigSeeder::class)->run();
    }

    /**
     * Intentionally empty: removing the entry would discard an address an admin may have changed,
     * and the entry is harmless once the code reading it is gone.
     */
    public function down(): void
    {
    }
};
