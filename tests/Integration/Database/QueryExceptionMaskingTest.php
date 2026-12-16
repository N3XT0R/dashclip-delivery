<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\DatabaseTestCase;

/**
 * ADR 0018: values of failing queries must not reach error messages, logs or error reports.
 */
final class QueryExceptionMaskingTest extends DatabaseTestCase
{
    public function testFailingQueryKeepsItsBoundValuesOutOfTheMessage(): void
    {
        try {
            DB::select('select * from table_that_does_not_exist where email = ?', ['person@example.com']);
            $this->fail('The query was expected to fail.');
        } catch (QueryException $exception) {
            $this->assertStringNotContainsString('person@example.com', $exception->getMessage());
            $this->assertSame(['person@example.com'], $exception->getBindings());
        }
    }

    public function testEveryConfiguredConnectionMasksBindings(): void
    {
        foreach (config('database.connections') as $name => $connection) {
            $this->assertTrue(
                $connection['mask_bindings_in_exception_messages'] ?? false,
                "Connection {$name} does not mask bindings in exception messages."
            );
        }
    }
}
