<?php

declare(strict_types=1);

namespace Tests\Characterization\Database\Migrations;

use App\Constants\Config\CensorConfigEntry;
use App\Models\Config;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

/** Secures configuration rollback before its data changes move from migrations into seeders. */
final class CensorConfigRollbackTest extends DatabaseTestCase
{
    #[DataProvider('rollbacks')]
    public function testRollbackRemovesOnlyItsSettingsAndIsRepeatable(string $migration, ?string $key): void
    {
        $unrelated = Config::factory()->withKey('unrelated_rollback')->withValue('keep')
            ->create(['cast_type' => 'string']);
        $before = Config::query()->where('key', '!=', $key ?? '')
            ->whereNotIn('key', $key === null ? array_keys(CensorConfigEntry::RULES) : [])
            ->orderBy('id')->get()->toArray();
        $rollback = require database_path('migrations/'.$migration.'.php');

        $rollback->down();
        $rollback->down();

        $remaining = Config::query()->orderBy('id')->get()->toArray();
        $this->assertSame($before, $remaining);
        $this->assertSame('keep', $unrelated->fresh()->value);
        $this->assertSame(
            $key === null ? 0 : 1,
            (int) DB::table('config_categories')->where('slug', 'censor')->count(),
        );
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function rollbacks(): iterable
    {
        yield 'whole category' => ['2026_09_29_200152_add_censor_config_entries', null];
        yield 'enabled only' => ['2026_09_30_090000_add_censor_enabled_config_entry', CensorConfigEntry::ENABLED];
        yield 'threads only' => ['2026_09_30_140000_add_censor_threads_config_entry', CensorConfigEntry::THREADS];
    }
}
