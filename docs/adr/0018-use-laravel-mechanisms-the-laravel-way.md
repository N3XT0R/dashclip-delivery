# 0018. Use Laravel Mechanisms The Laravel Way And Set Security-Relevant Defaults Deliberately

## Status

Accepted

## Context

The application is built on Laravel, Filament, Livewire and Passport. Typical defects in such
applications do not come from missing features but from framework mechanisms that exist and are not
used, or not used as intended:

- **Values in error messages.** `Illuminate\Database\QueryException` builds its message by putting the
  query bindings into the SQL text for readability. Emails, tokens or ids of users then end up in logs
  and error reports, although the query itself used bindings correctly. Laravel offers the connection
  option `mask_bindings_in_exception_messages` for this; it is not set in `config/database.php` yet.
- **Assumptions about inherited framework methods.** A subclass of a framework class that relies on
  an assumed return type of an inherited method can silently disable the protection it was meant to
  add. Such a defect is only found by a test of the unchanged path.
- **Values in SQL text instead of bindings.** A value concatenated into `DB::raw()` or `whereRaw()` is
  harmless while it is a constant, but the pattern bypasses bindings: with a variable it is SQL
  injection, and masking cannot help because the value is part of the SQL text.
- **Home-grown replacements.** Rebuilding validation, authorization, rate limiting, encryption or
  storage handling outside the framework breaks on the next upgrade and bypasses protections the
  framework applies.

## Decision

1. **Database values only as bindings.**
   - Values reach queries only through the query builder or Eloquent (`where`, `whereIn`,
     `update([...])`, ...).
   - Raw methods (`whereRaw`, `selectRaw`, `havingRaw`, `orderByRaw`, `DB::select`, `DB::statement`,
     ...) receive values only through their bindings array (`?` or named placeholders).
   - Values are never put into SQL strings by interpolation (`"... $var"`, `"... {$var}"`) or
     concatenation (`'...' . $var`). This also applies to constants, so the pattern does not appear in
     the first place.
   - The SQL text may only contain identifiers and fixed SQL fragments without data. Column or table
     names coming from variables are checked against a fixed allowlist (as the API does through the
     allowed filters and sorts of the query builder).
2. **Error messages contain no values.**
   - Every database connection in `config/database.php` sets
     `mask_bindings_in_exception_messages => true`. New connections take the option over.
   - Own exceptions do not put request values, personal data or secrets into their message. Context
     goes into the log context and follows ADR 0019.
3. **Framework features before home-grown code.** When Laravel or an installed package offers a
   feature, it is used and not rebuilt, for example:
   - validation through form requests and Filament form rules
   - authorization through policies, gates, Shield permissions and Passport scopes
   - guards and middleware
   - casts and enums
   - `Http::fake()` and the other testing fakes
   - rate limiting
   - encryption and hashing
   - storage disks
   - queues, Horizon and scheduled commands
   - notifications and mailables

   Home-grown code is only acceptable with a justification in the pull request, for example when the
   framework feature demonstrably does not exist or does not fit. Extensions use the intended
   extension points (`extend`, `macro`, container bindings, subclasses, Filament render hooks and
   plugins), not copied framework code.
4. **Framework classes are only extended against their verified contract.**
   - Whoever subclasses a Laravel, Filament or package class first reads the overridden method **and**
     every inherited method it calls in the installed `vendor/` code. Return types and side effects are
     not guessed.
   - Overrides delegate to `parent::` instead of copying the logic.
   - Every deviation from the framework behavior gets a regression test that also covers the unchanged
     path.
5. **Security-relevant framework defaults are set deliberately.**
   - Defaults that can reveal data or weaken a protection are set explicitly in the configuration and
     not taken over silently. Examples: bindings in exception messages, cookie `SameSite` and `Secure`,
     CORS, debug output, log context.
   - For every framework or package upgrade, the release notes are read as part of the pull request.
     New security-relevant options are checked and either set or explicitly rejected.

This ADR changes no code. Existing deviations are fixed in their own follow-up pull requests; at the
time of writing that is the missing `mask_bindings_in_exception_messages` option on the database
connections.

## Consequences

Positive consequences:

- values in queries are protected against SQL injection and are masked reliably in error messages,
  because masking only works for bindings
- fewer home-grown solutions that break on the next upgrade or bypass protections
- extensions of framework classes rest on the actual code instead of assumptions

Trade-offs:

- extending framework classes and upgrading takes more effort (reading vendor code and release notes)
- masked error messages no longer contain values; for debugging, `$e->getBindings()` or
  `$e->getRawSql()` is used locally on the exception object, not the log

## Examples

The examples are schematic.

Wrong: a value in the SQL text. It cannot be masked and is SQL injection with a variable:

```php
$query->whereRaw("team_id = {$teamId}");
```

Right: the value as a binding:

```php
$query->whereRaw('team_id = ?', [$teamId]);
```

Right: a security-relevant default set explicitly (`config/database.php`):

```php
'mariadb' => [
    'driver' => 'mariadb',
    'mask_bindings_in_exception_messages' => true,
    // ...
],
```
