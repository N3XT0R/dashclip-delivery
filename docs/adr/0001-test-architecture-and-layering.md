# 0001. Test Architecture And Layering

## Status

Accepted

## Context

This is a Laravel Filament plugin package. Its test suite must verify real behavior across distinct
architectural layers without relying on PHPUnit mocks, stubs, or abstract fixtures.

The package ships with a `workbench/` directory — a self-contained Laravel application used as the
host environment during testing. It provides real models, providers, factories, routes, and Filament
panel configuration. Any concrete helper class needed exclusively for testing is built inside
`workbench/` as a real, production-style implementation rather than a test double.

The three layers of behavior the suite must cover are:

- **Feature** — real HTTP request flows through the package endpoint
- **Integration** — real collaboration with framework and runtime boundaries (filesystem, Gate,
  Eloquent, SabreDAV node behavior)
- **Unit** — isolated class behavior exercised without crossing runtime boundaries

## Decision

The test suite is organized by behavior layer. Every test exercises real code paths. PHPUnit mocks
and stubs are never used. Where a collaborator needs test-specific behavior, a concrete workbench
implementation is built instead.

### Feature tests

Tests in `tests/Feature/` must execute a real Laravel HTTP request against the package endpoint.

Rules:

- use real request dispatch through Laravel test helpers such as `$this->call()`, `$this->get()`,
  or JSON helpers where applicable
- use real package services for the request pipeline
- do not use PHPUnit mocks or stubs
- where the production runtime cannot be exercised inside the PHPUnit process (e.g. `SabreServerRunner`
  terminates via `exit`), replace only that final edge with a concrete workbench implementation while
  keeping the rest of the pipeline real

### Integration tests

Tests in `tests/Integration/` must exercise real collaboration with external or framework boundaries.

Examples in this package:

- Gate authorization
- real filesystem interaction through storage disks
- real Eloquent persistence
- configuration-driven service resolution

Rules:

- use real framework services, real filesystem disks, and real persisted records
- do not use PHPUnit mocks or stubs
- if a collaborator needs test-specific behavior, provide a small concrete implementation inside
  `workbench/` rather than an in-memory fixture class
- instantiate container-registered classes through `$this->app->make()` rather than `new`; this
  exercises the full dependency chain, respects application-level overrides via `bindIf()`, and
  keeps integration tests consistent with how the class is resolved at runtime

### Unit tests

Tests in `tests/Unit/` cover isolated class behavior.

Rules:

- prefer plain `PHPUnit\Framework\TestCase` whenever Laravel infrastructure is not needed
- only use the package `tests/TestCase.php` when container, config, or filesystem integration is
  genuinely required
- do not use PHPUnit mocks or stubs
- use concrete workbench classes as collaborators when needed

Typical unit-test targets in this package:

- DTOs and value objects
- request/context orchestration classes
- validators and authenticators exercised with concrete workbench collaborators
- configuration-free adapter logic

### Workbench as the test application

`workbench/` is the single source of concrete test-support code. It is a real Laravel application
and must be treated as one: classes there follow the same quality standards as production source.

Workbench provides:

- a real `User` model and factory (`workbench/app/Models/User.php`,
  `workbench/database/factories/UserFactory.php`)
- a real Filament panel configuration (`workbench/app/Providers/Filament/AdminPanelProvider.php`)
- a real service provider for package registration in tests
  (`workbench/app/Providers/WorkbenchServiceProvider.php`)
- real routes and bootstrap used by the test HTTP kernel

When a test requires a concrete collaborator that does not yet exist in `workbench/`, it is built
there as a real class — not as a mock and not as a fixture in `tests/`.

### Tooling

The project uses PHPUnit for test execution.

Rules:

- write PHPUnit tests only
- do not introduce Pest tests
- local and CI execution invoke `vendor/bin/phpunit` or the existing Composer script wrappers

## Consequences

Positive consequences:

- test names, folders, and execution style match the actual architectural layer being verified
- feature tests provide confidence in the real HTTP entrypoint and request pipeline
- integration tests verify real framework and filesystem behavior
- unit tests stay small, fast, and easy to understand
- the suite reflects the package's contract-driven architecture; behavior is always verified through
  real code paths

Trade-offs:

- concrete workbench implementations take more upfront effort than a quick mock
- integration tests that use real filesystem or database services require more setup
- strict layer discipline requires moving tests when implementation boundaries become clearer

Operational consequence:

- new tests are reviewed not only for correctness, but also for correct layer placement and for
  whether they use real code paths instead of mocks

## Application repository adaptation (draft for PR review)

For this application repository, the existing Laravel application is the real test host.
Concrete filesystem adapters may live in `tests/Support/` under `Tests\Support`, using the
existing development autoloader. They operate on real temporary files through the production
storage contract, delegate unaffected operations to the real filesystem, and fail only the I/O
boundary under test. Resolve registered services through the container. This does not permit
mocks, stubs, in-memory-only fixtures, new dependencies, or coverage exclusions.

This bounded adaptation was accepted through NXT-42 / NXT-43 and remains subject to the CTO's
full ADR review of the implementation PR. It does not change the package-oriented Workbench
rules for repositories that actually provide a Workbench application.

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
