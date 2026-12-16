# 0023. Secure Behavior With Characterization Tests Before Every Refactoring

## Status

Accepted

## Context

Refactorings are meant to change structure and keep behavior. Whether behavior was really kept can
only be shown by tests that ran against the old code. Without them, review and inspection miss side
effects, edge cases and error paths, and a green test run after the change proves nothing if the tests
never covered what changed.

Refactorings happen everywhere, not only on `refactor/` branches: Boy Scout changes in feature work
(ADR 0010, ADR 0014), fixes for static analysis findings, reducing complexity, moving logic between
layers (ADR 0021, ADR 0022). They are done by people and by AI-assisted agents alike.

## Decision

**Existing code is only restructured once its observable behavior is secured by automated tests, and
these tests stay green and unchanged during and after the refactoring.** The rule applies to people
and to automated or AI-assisted agents alike.

### Scope

A **refactoring** in the sense of this ADR is any change to existing production code (especially
`app/`) that changes structure and is meant to keep observable behavior. The branch type does not
matter.

**Observable behavior** is everything visible outside the changed unit:

- return values and thrown exceptions of public methods
- HTTP responses (status, body, relevant headers, cookies), Filament pages and Livewire state
- database state and stored files
- dispatched events, jobs, mails and notifications
- outgoing HTTP calls
- cache and session contents

Exempt are purely mechanical, tool-driven renames without structural change, pure formatting and the
removal of provably dead code. The exemption is justified briefly in the pull request.

### Rules

1. **Characterization tests before the refactoring.** Existing code is not restructured while its
   observable behavior is not covered by sufficient automated tests. Missing tests are written
   **before** the first refactoring step.
   They live in `tests/Characterization/`, mirroring the namespace of the characterized code (ADR 0001).
2. **Actual behavior, not intended behavior.** Characterization tests capture what the code does today,
   not what it should do. They are written against the unchanged code: run the code, observe the
   result, then put the assertion on the observed result. Odd or wrong current behavior is still
   captured, marked as characterization in the test and reported as an issue; it is not fixed in the
   refactoring (rule 5).
3. **Baseline verification.** Before the first refactoring step all relevant tests, existing and new,
   pass against the unchanged code. For new characterization tests it is also shown that they detect
   changes: a short, deliberate change of the checked behavior turns the test red, and is then
   reverted. A test that cannot turn red secures nothing.
4. **Continuous verification.** The refactoring happens in small steps. After each step the relevant
   tests run; after the last step they run completely and CI is green. When a test turns red, the step
   is corrected or reverted, never the test. A red result only counts as flaky when the triage of
   ADR 0017 proves it.
5. **Separation of concerns.** Refactoring, bug fix and feature change are separate changes in separate
   pull requests (ADR 0015). A refactoring pull request contains no deliberate behavior change. A bug
   found while characterizing is documented and fixed in its own `bugfix/` pull request, before or
   after the refactoring.
6. **Test integrity.** During a refactoring, assertions of existing or new characterization tests are
   not adapted to changed behavior, weakened or removed. Forbidden in particular:
   - changing expected values, status codes or exceptions
   - replacing exact comparisons with looser ones (`assertSame` to `assertEquals`, an exact value to
     `assertNotNull` or "contains")
   - deleting, skipping (`markTestSkipped`, `markTestIncomplete`) or commenting out tests
   - shrinking data providers
   - adding retry loops

   The only allowed exception: a test bound to an **implementation detail** that disappears in the
   refactoring (a mocked internal collaborator, an internal class name, a call order without external
   effect) may be replaced by an equivalent behavior test. The replacement checks the same observable
   behavior, is written before the refactoring, is green on the old code, and the swap is justified in
   the pull request. Tests that move with moved classes keep their assertions.
7. **Behavioral contracts.** Tests check observable behavior through public interfaces: HTTP endpoints,
   Filament pages, public methods of services, use cases and repositories, jobs, commands, events. They
   do not reach private members through reflection and do not check internal calls without external
   effect. Only system boundaries (external services, I/O) are replaced with doubles, never the classes
   being refactored. For characterization tests the feature test is the first choice, because it
   survives the refactoring unchanged (ADR 0001).
8. **Risk-based coverage.** Besides the regular path, the tests cover every decision in the code being
   refactored (branch, validation, calculation, authorization), relevant edge cases (empty, `null`,
   boundaries, time boundaries with a fixed clock), error states (exceptions, `4xx`, `5xx`) and side
   effects (database, events, jobs, mails, files). Authentication, authorization, team separation,
   personal data and deletion are secured path by path.
9. **Breaking dependencies.** If code cannot be tested without a change, minimal mechanical changes
   without logic changes are allowed before the tests, such as injecting a dependency through the
   constructor, extracting an interface or adding a container binding. Each such change is its own
   commit, is named in the pull request and is directly followed by the characterization tests.
10. **Additional duties for AI-assisted agents.**
    - An agent does not change an assertion of an existing test to turn a red test green. If a red test
      cannot be fixed by correcting the refactoring, the agent stops the step and reports it.
    - Bugs it finds are reported, not fixed inside the refactoring.
    - It documents the baseline run and the final run (command, number of tests, result) in the pull
      request or its final report.
    - Hints from automated tools, such as Qlty findings, are no license for a refactoring without
      characterization tests.

### Acceptance criteria

A pull request that restructures existing code is only mergeable when all of the following are met and
traceable in the pull request:

- [ ] The description names the restructured code (classes, methods) and the tests that secure its
      behavior.
- [ ] Missing characterization tests are in their own commit **before** the first refactoring commit,
      and that commit is green on its own.
- [ ] The baseline run on the unchanged code is documented (command, number of tests, result), and the
      counter-check for new characterization tests is mentioned.
- [ ] Every line and branch of the restructured methods is executed by at least one test that checks
      its result (ADR 0010).
- [ ] The final run of the same tests is green, and CI is green.
- [ ] The diff of existing tests contains no changed, weakened, skipped or removed assertions;
      exceptions under rule 6 are justified one by one.
- [ ] The pull request contains no deliberate behavior change; bugs found while characterizing are
      documented as issues or separate pull requests.
- [ ] Changes to break dependencies (rule 9) are in their own commits and named.

The reviewer checks these points. In doubt, the reviewer checks out the test commit alone and runs it
against the old code.

## Consequences

Positive consequences:

- only tests prove that behavior stayed the same; characterization tests make today's behavior
  executable and therefore checkable
- baseline run and counter-check make sure the starting point is green and the tests detect anything
  at all
- separate changes keep reviews judgeable and rollbacks targeted

Trade-offs:

- a refactoring starts with writing tests, which makes it slower at first
- code that is hard to test needs preparatory, mechanical commits before the real work
