---
name: dependency-update
description: Use when the user wants Composer or npm dependencies updated, outdated packages checked, constraints raised, or the security state of dependencies listed, e.g. "Pakete aktualisieren", "composer update", "npm update", "outdated prüfen", "composer audit", "Update-Runde".
---

# Dependency update

## Overview

One round of updates on the dev branch: refresh the lock files, raise outdated constraints, check
the quality gates, list the audit results and open a pull request. Dependabot already opens single
patch and minor updates against the release branch; this skill covers the rest (several packages
at once, constraint bumps, npm, majors) and runs against the dev branch (ADR 0015).

Composer and npm run inside the container, never on the host: PHP and Node versions differ there
and the lock files would come out wrong.

```bash
docker compose exec -T sharing composer <command>
docker compose exec -T sharing npm <command>
```

If the container is not running (`docker compose ps sharing`), ask the user to start it
(`docker compose up -d`). Never fall back to the host.

## Preconditions

1. `git status --porcelain` is empty: an update must not bundle foreign changes.
2. `git fetch origin` and branch off the highest dev branch:
   `git switch -c chore/dependency-update-$(date +%F) --no-track origin/<major>.x-dev`.
3. The container's `vendor/` matches the lock file: `docker compose exec -T sharing composer install`.

## Steps

### 1. Inventory

Look first, change afterwards. Collect both lists and show them to the user:

```bash
docker compose exec -T sharing composer outdated --direct --format=json
docker compose exec -T sharing npm outdated --json || true
```

`npm outdated` exits with 1 when something is outdated; that is no error. Sort the packages:

| Group | Handling |
|---|---|
| patch or minor inside the constraint | step 2, without asking |
| minor outside the constraint | step 3, raise the constraint, without asking |
| major | step 3, **only after explicit confirmation**, one at a time |

Only direct dependencies get raised constraints; transitive ones move through the lock files.

### 2. Update inside the constraints

```bash
docker compose exec -T sharing composer update --with-all-dependencies
docker compose exec -T sharing npm update
```

Only `composer.lock` and `package-lock.json` may change here. Anything else changing is a reason to
look closer, not to commit.

### 3. Raise constraints

Set the constraint in `composer.json` or `package.json` per package, keeping the style of the file
(Composer `^X.Y`; pinned versions are not switched to `^` without asking). Then resolve again:

```bash
docker compose exec -T sharing composer update <package> --with-all-dependencies
docker compose exec -T sharing npm install
```

For majors additionally:

- Before each major, ask the user: package, old and new version, link to the release notes or
  upgrade guide, and the expected impact. Read the release notes for new security-relevant
  defaults (ADR 0018).
- At most one major of a core package per pull request (`laravel/framework`, `filament/filament`,
  `laravel/passport`, `phpunit/phpunit`, `vite`, `tailwindcss`), so that the
  result stays bisectable.
- Majors of the own packages (`n3xt0r/*`) are coordinated with the user; bugs found there are
  fixed in their own repository (ADR 0013).
- Code changes required by an upgrade guide go into the same pull request, minimal and in their
  own commit. If it grows into a rebuild, stop and report.
- A bump that fails (conflict, red tests, too much effort) is reset and listed as "deferred" with
  its reason.

### 4. Generated files

- After Composer updates: `docker compose exec -T sharing php artisan filament:upgrade`; changed
  files below `public/css/filament`, `public/js/filament` or `public/fonts/filament` are committed
  in their own `build(assets)` commit.
- After npm updates: `docker compose exec -T sharing npm run build`; `public/build` is committed,
  because it is served as is.
- After updates of `darkaonline/l5-swagger` or `zircote/swagger-php`:
  `docker compose exec -T sharing php artisan l5-swagger:generate --all`; a changed document is a
  finding to report, not to commit silently.

### 5. Quality gates

All of them green before committing:

```bash
docker compose exec -T sharing vendor/bin/pint --dirty
docker compose exec -T sharing php artisan test --compact
docker compose exec -T sharing npm run build
```

The full suite can be killed for memory when run with `--parallel`; run it without, or directory
by directory. A red test is first checked for flakiness (ADR 0017) before it counts as a result of
the update. New deprecations are a real result: fix them or defer the package. Gates are never
bypassed.

### 6. Audits

After the update, so that the list shows the new state:

```bash
docker compose exec -T sharing composer audit --format=json
docker compose exec -T sharing npm audit --json || true
```

Both exit non-zero when they find something; that is expected. Do not run `npm audit fix`
blindly and never with `--force`: fixes go through steps 2 and 3 so they stay visible in the diff.
Findings in dev dependencies are listed separately.

Report in the chat (no report file in the repository):

```markdown
## Updated packages
### Composer
| Package | Old | New | Type |
### npm
| Package | Old | New | Type |
Deferred: <package: reason> (or: none)

## composer audit
| Package | Version | Advisory | Severity | Fixed in | Status |

## npm audit
| Package | Version | Advisory | Severity | Direct/transitive | Fixed in | Status |

## Assessment
<one to three sentences: remaining risk, most urgent open finding, next step>
```

Open findings of severity high or critical are named explicitly with a proposed next step.

### 7. Changelog, commit, pull request

- A changelog fragment (skill `changelog`) is needed when the update has an effect outside, for
  example a fixed security advisory (`security`) or a major with changed behavior (`changed`).
  A plain lock refresh needs none.
- Commit only the changed dependency and generated files:
  `build(deps): update composer and npm dependencies` (ADR 0007), code adaptations in a second
  commit `build(deps): adapt to <package> <major>`.
- **Ask before push and pull request.** Then `git push -u origin HEAD` and
  `gh pr create --base <major>.x-dev`, with the tables from step 6, deferred packages, code
  adaptations and the gate results in the description.
