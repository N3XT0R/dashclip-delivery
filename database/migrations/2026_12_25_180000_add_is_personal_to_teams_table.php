<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('teams', static function (Blueprint $table): void {
            $table->boolean('is_personal')->default(false)->after('owner_id');
        });

        // the team created together with the account is each owner's oldest team
        DB::table('teams')
            ->whereNotNull('owner_id')
            ->selectRaw('MIN(id) as id')
            ->groupBy('owner_id')
            ->pluck('id')
            ->chunk(500)
            ->each(static fn ($ids) => DB::table('teams')->whereIn('id', $ids->all())->update(['is_personal' => true]));
    }

    public function down(): void
    {
        Schema::table('teams', static function (Blueprint $table): void {
            $table->dropColumn('is_personal');
        });
    }
};
