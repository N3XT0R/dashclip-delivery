<?php

declare(strict_types=1);

namespace Tests\Integration\Seeders;

use App\Constants\Config\CensorConfigEntry;
use App\Models\Config;
use Database\Seeders\CensorConfigRollbackSeeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

/** Verifies selective rollback, retained unrelated settings and repeatable seeder execution. */
final class CensorConfigRollbackSeederTest extends DatabaseTestCase
{
    #[DataProvider('rollbacks')]
    public function testRollbackRemovesOnlyItsSettingsAndIsRepeatable(?string $key): void
    {
        $unrelated = Config::factory()->withKey('unrelated_rollback')->withValue('keep')
            ->create(['cast_type' => 'string']);
        $before = Config::query()->where('key', '!=', $key ?? '')
            ->whereNotIn('key', $key === null ? array_keys(CensorConfigEntry::RULES) : [])
            ->orderBy('id')->get()->toArray();
        $rollback = $this->app->make(CensorConfigRollbackSeeder::class);

        $rollback->run($key);
        $rollback->run($key);

        $remaining = Config::query()->orderBy('id')->get()->toArray();
        $this->assertSame($before, $remaining);
        $this->assertSame('keep', $unrelated->fresh()->value);
        $this->assertSame(
            $key === null ? 0 : 1,
            (int) DB::table('config_categories')->where('slug', 'censor')->count(),
        );
    }

    /** @return iterable<string, array{?string}> */
    public static function rollbacks(): iterable
    {
        yield 'whole category' => [null];
        yield 'enabled only' => [CensorConfigEntry::ENABLED];
        yield 'threads only' => [CensorConfigEntry::THREADS];
    }
}
