<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Remember which downloads the submitters were told about. Earlier downloads count as reported,
     * so nobody receives a message about old ones after the update.
     */
    public function up(): void
    {
        Schema::table('downloads', static function (Blueprint $table): void {
            $table->timestamp('submitter_notified_at')->nullable()->index();
        });

        DB::table('downloads')->update(['submitter_notified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('downloads', static function (Blueprint $table): void {
            $table->dropIndex(['submitter_notified_at']);
            $table->dropColumn('submitter_notified_at');
        });
    }
};
