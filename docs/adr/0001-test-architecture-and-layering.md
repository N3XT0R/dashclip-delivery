# 0001. Test Architecture And Layering

## Status

Accepted

Revised: the first version described a Filament plugin package with a `workbench/` application and
forbade every kind of test double. Neither matches this application, whose suite uses Mockery and
concrete fakes in `tests/Support/`. This version describes the suite as it is meant to be.

## Context

The application has tests of different kinds, but without a binding definition of what each kind is
for, the same problems keep appearing:

- unit tests that touch the database and become slow and fragile
- integration tests that mock away exactly the database collaboration they are meant to verify
- feature tests that know too many infrastructure details and break on every refactor
- reviews without a shared expectation of which kind of test a class needs

A clear split into three test layers gives consistent expectations, fast feedback and a suite that
stays maintainable.

Tests run inside the `sharing` container, for example
`docker compose exec sharing php artisan test --compact <path>`. CI runs the suite with
`php artisan test --parallel` against SQLite.

## Decision

The suite is organized into three binding layers. Each layer has its own folder, base class and
rules for collaborators.

### Atomicity

Every test checks exactly one behavior: one cause, one effect. Several assertions in one test are
fine when together they describe that single behavior (for example status code and body of one
response). Tests are independent of each other and never rely on state left by another test.

### Unit tests (`tests/Unit/`)

Unit tests cover isolated logic without database access and without other I/O.

Base class, in order of preference:

1. `PHPUnit\Framework\TestCase`: the default. It does not boot the application and is used whenever
   the code under test needs no container, config, facades or filesystem.
2. `Tests\TestCase`: only when the code under test really needs the application (container bindings,
   `config()`, facades, storage).

Rule of thumb: if the test works without `$this->app`, `config()` and facades, it extends
`PHPUnit\Framework\TestCase`.

Typical targets: DTOs and value objects, enums, pipeline steps, resolvers and builders, small services
whose collaborators can be replaced.

### Integration tests (`tests/Integration/`)

Integration tests verify how a class works together with real infrastructure.

- They extend `Tests\DatabaseTestCase`, which refreshes the database and runs the
  `DatabaseSeeder` before each test.
- Test data comes from model factories.
- They use real framework services: Eloquent, the queue, notifications, `Storage::fake()` disks.
- No outgoing HTTP calls: external APIs are replaced with `Http::fake()` or a fake implementation.
- Typical targets: repositories, services with queries, jobs, listeners, notifications, mailables.

### Feature tests (`tests/Feature/`)

Feature tests verify behavior from the outside, the way a user or API client sees it.

- They send real requests through the application (`$this->get()`, `$this->postJson()`, ...) or drive
  Filament pages and Livewire components through their public test helpers.
- They extend `Tests\DatabaseTestCase` when they need data, `Tests\TestCase` otherwise.
- External HTTP dependencies are faked with `Http::fake()`; queues, events, mail and notifications
  with the matching Laravel fakes where the test is about the dispatch, not the effect.
- Typical targets: API endpoints, Filament pages and resources, middleware, console commands, complete
  request and response cycles.

### Characterization tests (`tests/Characterization/`)

Characterization tests pin the current behavior of existing code before it is restructured (ADR 0023).
They are kept apart from the regular layers, so that a reviewer sees at a glance which tests secure a
refactoring and must stay unchanged while it runs.

- The folder mirrors the namespace of the characterized code below `app/`, for example
  `tests/Characterization/Console/Commands/VideoProcessing/RequeueStaleVideosCommandsTest.php` for
  `App\Console\Commands\VideoProcessing\*`. The namespace is `Tests\Characterization\...`.
- Each test still follows the rules of the layer it works in: a characterization test that sends a
  request is written like a feature test, one that needs the database like an integration test, and it
  uses the same base class.
- The class PHPDoc names the refactoring it secures, for example "before the requeue commands share
  their query".
- They are permanent regression tests. After the refactoring they stay where they are and keep their
  assertions; they are only changed later like any other test, through a deliberate behavior change.
- Tests that already existed before a refactoring stay in their layer; only tests written for the
  refactoring go here.

### Test doubles

- PHPUnit's own doubles (`$this->createMock()`, `$this->getMockBuilder()`, `$this->createStub()`)
  are forbidden.
- A collaborator is replaced either with **Mockery** or with a **concrete fake**: a small, real
  implementation of the interface that records its input or returns prepared output.
- Concrete fakes live in `tests/Support/` (for example `FakeUnzipService`) and follow the same quality
  standards as production code.
- Laravel's own fakes (`Storage::fake()`, `Queue::fake()`, `Event::fake()`, `Mail::fake()`,
  `Notification::fake()`, `Http::fake()`) are the first choice for framework boundaries.

### Test conventions

#### Time-dependent tests

A test that depends on the current time (expiry, scheduling, "within the last 30 days") never takes
the time implicitly from `now()`. It fixes the time with `Carbon::setTestNow()` in `setUp()` and resets
it in `tearDown()`, or uses `$this->travelTo()`.

```php
protected function setUp(): void
{
    parent::setUp();
    Carbon::setTestNow('2026-01-15 12:00:00');
}

protected function tearDown(): void
{
    Carbon::setTestNow();
    parent::tearDown();
}
```

A test based on the real clock gives different results depending on when it runs, especially near
time windows, midnight or the end of a month.

#### Resolving from the container

Tests resolve classes with `$this->app->make()`, not with the global `app()` helper.

```php
// Wrong
$service = app(InfoCsvValidationService::class);

// Right
$service = $this->app->make(InfoCsvValidationService::class);
```

`$this->app->make()` makes the dependency on the test's own application explicit and keeps overrides
registered with `$this->app->instance()` visible at the call site.

#### Test data only from factories

Model factories are the only source of test data. They offer two kinds of methods, and both are used
consistently:

- **State methods** describe *what* a model is: `User::factory()->admin(GuardEnum::STANDARD)`,
  `Channel::factory()->paused()`.
- **Relation methods** describe *what it is linked to*: `User::factory()->withOwnTeam()`,
  `Video::factory()->withClips(1, $user)`.

Before passing a foreign key as an attribute or using `->for()`, check whether a matching relation
method exists. If it does, it must be used.

Seeded records are not used as test data. A test that looks up a record created by a seeder and
changes it for its own purpose couples itself to the seeder and changes state other tests may rely
on. Such records are created with a factory as well. No cleanup is needed: `DatabaseTestCase`
refreshes the database for every test.

### Overview

| Criterion            | Unit (plain)                 | Unit (app)        | Integration              | Feature                      |
|----------------------|------------------------------|-------------------|--------------------------|------------------------------|
| Database             | No                           | No                | Yes (factories)          | Yes (factories)              |
| Outgoing HTTP        | No                           | No                | No (faked)               | No (`Http::fake()`)          |
| Application boots    | **No**                       | Yes               | Yes                      | Yes                          |
| Base class           | `PHPUnit\Framework\TestCase` | `Tests\TestCase`  | `Tests\DatabaseTestCase` | `Tests\DatabaseTestCase`     |
| Test doubles         | Mockery, concrete fakes      | Mockery, fakes    | Laravel fakes, fakes     | Laravel fakes                |
| Unit under test      | One class                    | One class + app   | Class + infrastructure   | Endpoint, page, command      |

Characterization tests (`tests/Characterization/`) take the column of the layer they work in.

### Tooling

- Tests are written for PHPUnit; Pest is not used.
- How much a change must be covered is defined in ADR 0010.
- How to keep tests deterministic is defined in ADR 0017.

## Rules

1. **Every test has an obvious layer.** A test that touches the database is not a unit test. A test
   that mocks the database collaboration it is supposed to verify is not an integration test.
2. **No PHPUnit doubles.** Mockery or a concrete fake in `tests/Support/` replaces a collaborator.
3. **Fixed time.** Time-dependent tests fix the clock.
4. **`$this->app->make()` in tests.** The global `app()` helper is not used in tests.
5. **Factories first.** State and relation methods of the factory are used before raw attributes;
   seeded records are not reused as test data.

## Consequences

Positive consequences:

- reviews have a clear expectation: every test has an obvious place
- unit tests without an application boot are as fast and deterministic as possible
- one double library across the suite instead of a mix with PHPUnit doubles
- integration tests verify exactly what they are for: real collaboration with the database and the
  framework
- feature tests give confidence in the behavior as users and API clients see it

Trade-offs:

- placing a new test needs a moment of thought
- existing tests that mix layers, call `app()` (currently around 90 files) or reuse seeded records are adjusted when they are touched (Boy Scout Rule), not in
  a dedicated rewrite

## Censor process-contract adaptation (accepted in NXT-69)

For PR #454, only the external ONNX CLI may be substituted by a concrete CLI in
`tests/Support/Censor`. The production container binding, Symfony Process, persisted settings,
argument construction, timeout, exit-code handling and output validation stay real. The support
CLI accepts the complete argument contract and actually transforms real video fixtures with
FFmpeg full-frame blur into decodable media. Frame counts come from decoding the output;
regions count full-frame filters applied, never detected plates. Received settings that do not
control FFmpeg are logged separately and verified across subsequent database changes.

Test support configures files, database settings and the process; it does not implement
VideoCensorInterface. No inline programs, constant reports, text media, unchanged copies or
unconditional failures are allowed. Invalid media exercises processing failure; missing real
script/model configuration exercises unavailability. Only after successful media processing may
named protocol/filesystem fault modes corrupt its report or remove/truncate its output.
Timeout tests perform ongoing media processing and prove both startup and termination. A pipe
supervisor terminates FFmpeg and removes temporary media if the CLI is killed by the production
timeout. Tests verify a decoded image changes, settings reception, errors and cleanup.

This decision approves the boundary design, not PR #454. No dependencies, workflows, hooks or
coverage exclusions change. Existing Actions alone execute these tests. They establish process
and orchestration contracts, never ONNX, CPUExecutionProvider, plate detection or feature
acceptance. Full CTO review remains required before QA; Ilya confirms this ADR with the merge.
