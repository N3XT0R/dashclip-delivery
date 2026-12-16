# 0015. Branch Naming Convention With Type Prefixes

## Status

Accepted

## Context

The repository works with long-lived version branches and short-lived topic branches:

- `<major>.x` (for example `4.x`) is the release line of a major version. Releases are tagged there.
- `<major>.x-dev` (for example `4.x-dev`) is the integration branch of that major version. Topic
  branches start from it and return to it through a pull request.
- Older release lines (for example `3.x`) only receive maintenance.

Topic branches have so far followed a soft convention (`feature/`, `bugfix/`, `docs/`, `chore/`) that
is not written down anywhere, and some branches deviate (`fix/`). Without a binding rule:

- the type of a change, and with it the expectation on tests, changelog and review, is not visible at
  a glance
- open pull requests are harder to sort (feature, fix, refactoring, tooling)
- a branch started from the wrong base pulls unrelated commits into its pull request

ADR 0007 already defines the commit types. This ADR defines the matching branch names.

## Decision

### One topic per branch

Every branch contains exactly one logically separated topic. Several topics go into separate branches
with their own pull requests.

### Base and tracking

Topic branches start from the integration branch of the highest major version, currently `4.x-dev`,
without tracking it:

```bash
git switch -c feature/139-preferred-channel --no-track origin/4.x-dev
```

Tracking the integration branch would make a later plain `git push` target it. The branch gets its own
upstream with the first `git push -u origin <branch>`. Nothing is committed or merged directly onto a
`<major>.x` or `<major>.x-dev` branch; every change lands through a pull request.

### Name scheme

`<type>/<short-description>`, or `<type>/<issue>-<short-description>` when a GitHub issue exists
(for example `feature/139-preferred-channel`). The description is short, English and kebab-case.

### Type prefixes

Exactly one prefix, lower case, followed by `/`:

| Prefix      | Purpose                                                                    |
|-------------|----------------------------------------------------------------------------|
| `feature/`  | New functionality or an extension of existing behavior                     |
| `bugfix/`   | A fix with an effect users or API clients can observe                      |
| `refactor/` | A structural change that keeps the observable behavior (ADR 0023)          |
| `ci/`       | CI, pipeline and build changes                                             |
| `chore/`    | Tooling, configuration, dependencies, merges between version branches      |
| `docs/`     | Documentation only                                                         |

The prefix sets the expectation on the change:

- `refactor/` promises unchanged observable behavior; the existing tests stay green without changed
  assertions (ADR 0023).
- `feature/` and `bugfix/` bring new or changed logic and therefore new tests (ADR 0010).
- The commit types of ADR 0007 match the prefix (`feat` on `feature/`, `fix` on `bugfix/`, and so on).

Branches created by tools (for example `dependabot/...`) and the version branches themselves are
exempt.

## Rules

1. **One topic per branch.** In doubt, split: a pure `refactor/` part separate from the
   behavior-changing `feature/` or `bugfix/` part.
2. **Start from the highest `<major>.x-dev` without tracking it.**
3. **A typed prefix from the table above.** `fix/` and unprefixed names are not used for new branches.
4. **Changes land through pull requests.** No direct commits or merges onto version branches.

## Consequences

Positive consequences:

- the type of a change is visible from the branch name
- open pull requests can be sorted at a glance
- the practice that was already lived is now binding and can be looked up

Trade-offs:

- marginal effort when creating a branch
- borderline cases (a refactoring with a small behavior change) need a conscious decision and are
  usually split

## Examples

```bash
# Good: one topic, typed prefix, issue number, right base without tracking
git switch -c feature/139-preferred-channel --no-track origin/4.x-dev
git switch -c bugfix/321-oauth-client-creation --no-track origin/4.x-dev
git switch -c chore/merge-4.x-into-4.x-dev --no-track origin/4.x-dev

# Bad: no type prefix
git switch -c csv-fixes --no-track origin/4.x-dev

# Bad: tracks the integration branch, a later plain `git push` targets it
git switch -c feature/foo origin/4.x-dev
```
