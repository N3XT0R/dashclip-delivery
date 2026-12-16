# 0016. Data Changes Through Seeders Triggered By Migrations

## Status

Accepted

## Context

Deployments only run migrations; they are the one place whose execution on every environment is
guaranteed. Besides schema changes, regular **data changes** are needed as well: publishing release
news, maintaining permissions, roles and Passport scopes, backfilling existing rows or removing
orphaned entries.

When such a data change is written directly into a migration (`DB::table()->insert()`, model calls),
the same problems keep coming back:

- the logic cannot be reused for local setup (`db:seed`) or a later repeat and gets duplicated
- an anonymous migration class cannot be called sensibly from a test, a seeder can
- whether the logic survives a second run is undocumented, because a migration runs exactly once
- domain data logic is spread over the migrations folder instead of sitting in one findable place

The pattern "migration triggers seeder" is already used, for example by the release news migrations
that call `ReleaseNewsSeeder`, and the seeders are covered by tests in `tests/Integration/Seeders/`.
It was not written down as a convention yet.

## Decision

Schema and data are separated.

- **Migrations contain schema changes only.** Every data change (creating, changing, backfilling or
  deleting rows) is implemented in a **seeder** under `database/seeders/`.
- When the data change must run with the deployment, **a migration triggers the seeder**. The seeder is
  resolved from the container and run directly, with arguments when it needs them:

  ```php
  public function up(): void
  {
      app(ReleaseNewsSeeder::class)->run('4.13.1');
  }
  ```

- **Seeders are idempotent** (`updateOrCreate`, `firstOrCreate`, `upsert`, `whereIn()->delete()`): a
  repeated run, whether through another migration, `db:seed` or local setup, causes no harm and no
  duplicates.
- **Seeders are covered by an integration test** (ADR 0001, ADR 0010) that checks the data effect and
  that unrelated rows stay untouched.
- The `down()` method of such a trigger migration usually stays **empty on purpose** and says why in
  its PHPDoc (published content stays, a deleted entry whose code is gone must not come back, a
  backfill can rarely be reversed meaningfully).
- Exception: a trivial one-off backfill that belongs inseparably to the schema change of the same
  migration (for example a new non-null column with a computed start value) may stay in the migration
  when a seeder adds nothing.

## Rules

1. **No data changes in migrations**, apart from the trivial backfill exception above.
2. **Deployment-relevant data changes are seeders triggered by a migration.**
3. **Seeders are idempotent.**
4. **Seeders have an integration test.**
5. **Seeders make no assumptions about the runtime state.** They run inside a migration without a
   request, an authenticated user or a selected team.

## Consequences

Positive consequences:

- data logic is reusable (deployment, local setup, a manual `php artisan db:seed --class=...`) and
  lives in one place
- seeders are directly testable, and idempotency makes repeated runs safe
- migrations stay small and focused on the schema; reviews can judge schema and data separately

Trade-offs:

- a data change consists of two files (seeder and trigger migration) instead of one
- seeders must not rely on application state that only exists during a request
