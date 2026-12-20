<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Constants\Config\CensorConfigEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class CensorConfigRollbackSeeder extends Seeder
{
    /** Remove the selected setting, or the complete processing category when rolling it back. */
    public function run(?string $key = null): void
    {
        if ($key !== null) {
            DB::table('configs')->where('key', $key)->delete();

            return;
        }

        $categoryId = DB::table('config_categories')->where('slug', CensorConfigEntry::CATEGORY)->value('id');
        if ($categoryId === null) {
            return;
        }

        DB::table('configs')->where('config_category_id', $categoryId)->delete();
        DB::table('config_categories')->where('id', $categoryId)->delete();
    }
}
