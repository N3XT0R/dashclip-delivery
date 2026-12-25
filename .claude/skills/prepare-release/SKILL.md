---
name: prepare-release
description: Use when a new DashClip Delivery version is to be released, tagged or published, including patch releases of an urgent fix straight onto the release branch (hotfix), or when the user says things like "release machen", "neue Version raus", "Tag setzen", "4.x-dev nach 4.x" or "Hotfix ausrollen".
---

# Prepare a release

## Overview

A release moves the reviewed state of the dev branch onto the release branch and tags it there.
Branches (ADR 0015): `<major>.x-dev` collects the work, `<major>.x` is the release branch.

The pipeline does the rest: tagging `X.Y.Z` on `<major>.x` starts `.github/workflows/changelog.yml`,
which moves `.changes/unreleased/` into `.changes/X.Y.Z/`, regenerates `CHANGELOG.md`, sets the
`version` in `config/app.php` and commits `chore(release): X.Y.Z` to the release branch. Never do
any of that by hand.

Push, pull requests, merges and tags act on the shared repository and are hard to undo. Do each of
them only after the user confirmed it. Merges into `<major>.x` are done by the user unless they
explicitly ask you to merge.

## Regular release

### 1. Preconditions

- `git status --porcelain` is empty; otherwise show the changes and ask what to do with them.
- `git fetch origin --tags --prune`.
- Determine the branches: the highest `origin/*.x-dev` and its release branch `origin/<major>.x`.
- The release branch is contained in the dev branch:
  `git merge-base --is-ancestor origin/<major>.x origin/<major>.x-dev`. If not, the last release
  or a Dependabot merge was not brought back; do step 8 for that state first.

### 2. Collect the changes

- `docker compose exec -T sharing php artisan changelog:unreleased` lists the fragments of the dev
  branch. Dependabot updates merged into `<major>.x` carry no fragment.
- `git log --oneline --no-merges origin/<major>.x..origin/<major>.x-dev` shows what else is
  pending. Without fragments and without relevant commits: report it and stop.

### 3. Derive the version (SemVer)

| Fragment types present | Bump |
|---|---|
| a breaking change (removed or changed behavior of the API or of a workflow users rely on) | major |
| `added` or `changed` | minor |
| only `fixed`, `security`, `deprecated` | patch |

The last version is the highest tag (`git tag --sort=-v:refname | head -1`). In doubt, choose the
lower bump and ask. A major bump is always confirmed explicitly.

### 4. Release review

Every release gets a review of its whole content, even though each pull request was reviewed:
defects often only show in combination, or slipped through a single review.

1. **Completeness:** for every pull request merged into the dev branch since the last release
   (`gh pr list --state merged --base <major>.x-dev --search "merged:>=<date of last tag>"`), its
   head commit is contained in the dev branch. Commits pushed after a merge are reported; they
   need a follow-up pull request. Also check open pull requests that the user expects in this
   release (`gh pr list --base <major>.x-dev`).
2. **Code review** of `origin/<major>.x...origin/<major>.x-dev` with the `code-review` skill at
   level `high`, excluding generated files (`composer.lock`, `package-lock.json`, `public/build`,
   `public/css|js|fonts/filament`, `storage/api-docs`, `CHANGELOG.md`, `.changes/`). Ask it to
   check at least:
   - security: policies, permissions and API scopes, tenant separation, bindings only in SQL,
     no personal data or secrets in logs and exceptions (ADR 0018, ADR 0019)
   - data loss: mass `delete()`/`update()`/`forceDelete()`, soft deletes, missing grouping of
     `orWhere`, and that foreign data survives every deletion
   - migrations and seeders: reversibility, runtime on large tables (ADR 0016)
   - API compatibility: paths, fields, status codes, bumped `OA\Info` version (ADR 0011)
   - frontend and dependency majors, which often change the look without a red test
3. Verify every finding yourself before reporting it, and classify it: blocks the release, fix
   before the release, or follow-up. Fixes go through their own pull request into the dev branch,
   never silently into the release.

Without findings, say so and name the checked range.

### 5. Release news

Every version gets a news article (skill `release-news`). It is merged into the dev branch before
the release pull request, so that the deploy publishes it.

### 6. Propose and confirm

Show: last version, proposed version, today's date, a short summary of the fragments, the result
of the review, and whether the release news is merged. **Wait for confirmation.**

### 7. Release pull request, tag and pipeline

1. Open the pull request from the dev branch into the release branch:
   `gh pr create --base <major>.x --head <major>.x-dev --title "chore(release): X.Y.Z"`, with the
   fragment summary and the review result in the description.
2. It is merged **with a merge commit, never squashed**, so that the dev history stays the same
   on both branches. Wait for the user to merge (or to ask you to).
3. After the merge, confirm the tag with the user, then tag the merge commit and push it:
   `git fetch origin && git tag X.Y.Z origin/<major>.x && git push origin X.Y.Z`.
4. Watch the workflows: `gh run list --workflow changelog.yml --limit 3` and `gh run watch <id>`.
   Check afterwards that `origin/<major>.x` carries the commit `chore(release): X.Y.Z` and that
   `.changes/X.Y.Z/` exists. A failed run is reported with its log (`gh run view <id> --log-failed`).

### 8. Bring the release back into the dev branch

The release commit and any Dependabot merges exist only on the release branch, so they are merged
back right away:

1. `git switch -c chore/merge-<major>.x-into-<major>.x-dev --no-track origin/<major>.x-dev`
2. `git merge --no-ff origin/<major>.x`
3. Typical conflicts:
   - `.changes/`: fragments released with this version belong in `.changes/X.Y.Z/`; fragments of
     the dev branch that were not part of the release stay in `.changes/unreleased/`.
   - `composer.lock`: take the release branch side when it only holds newer patch versions, then
     `docker compose exec -T sharing composer install` and check `composer validate`.
4. After a changed `composer.lock`: `docker compose exec -T sharing php artisan filament:upgrade`
   and commit republished assets below `public/` in their own `build(assets)` commit.
5. Push and open the pull request into the dev branch; it is merged with a merge commit.

## Patch release of an urgent fix (hotfix)

Used when a fix must go live without the rest of the dev branch.

1. **Suitability:** the fix needs no new environment variable or host configuration, no new
   service in `docker-compose.yml` and no irreversible migration. Otherwise it is a regular
   release.
2. Branch from the release branch: `git switch -c bugfix/<issue>-<short-description> --no-track
   origin/<major>.x`. Fix with a regression test, changelog fragment of type `fixed`.
3. Pull request into `<major>.x` (title `fix(<area>): ...`), merged with a merge commit after
   the user approved it.
4. Tag the next patch version on `<major>.x` (steps 6 and 7.3 to 7.4 above).
5. Bring it back into the dev branch (step 8) in the same session, so that the fix is not lost
   with the next release.

## Common mistakes

- Editing `CHANGELOG.md`, `config/app.php` or `.changes/<version>/` by hand: the pipeline does it.
- Squashing the release pull request: the branches then drift apart and the next back-merge
  conflicts.
- Tagging a commit on the dev branch: the changelog workflow only accepts tags on `<major>.x`.
- Forgetting step 8: the next release then repeats conflicts and loses the release commit.
