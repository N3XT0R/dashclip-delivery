---
name: sync-open-prs
description: Use when the user wants their open pull requests brought up to date with the dev branch, conflicts with 4.x-dev resolved, or failing checks of their pull requests fixed after such a merge, e.g. "bring meine PRs auf Stand", "Konflikte mit 4.x-dev auflösen", "4.x-dev in meine Branches mergen".
---

# Sync open pull requests with the dev branch

## Overview

Merges the dev branch into the branches of the user's open pull requests **that have conflicts
with it**, resolves the conflicts in the sense of the branch, pushes and checks CI. Branches that
merge cleanly are left alone: GitHub merges them without help, and a merge commit there is only
noise in the review.

## Principles

- Only open pull requests of the user that target the highest `<major>.x-dev` branch.
- Only branches GitHub reports as conflicting (`mergeable: CONFLICTING`).
- Merge, never rebase, never force-push; pushed history is not rewritten.
- Never in the user's working tree: each branch is merged in its own worktree below
  `.worktrees/` (ignored by git, but inside the container mount), so the current branch of the
  user stays untouched.
- Conflicts are resolved in the sense of the branch: what the branch removed on purpose stays
  removed, what the dev branch added is kept.
- PHP, Composer and npm only inside the container (`docker compose exec -T sharing ...`).

## Steps

### 1. List the pull requests

```bash
git fetch origin --prune
gh pr list --author @me --base <major>.x-dev --state open \
  --json number,headRefName,title,isDraft,mergeable
```

`mergeable` can be `UNKNOWN` right after a push; ask again after a few seconds. Show the list as a
table (number, branch, title, draft, mergeable) and let the user confirm which ones to sync. Nothing
is pushed without that confirmation.

### 2. Merge the conflicting branches

For each confirmed branch with `CONFLICTING`, first make sure no local work would be lost: if a
local branch of that name exists, `git log origin/<branch>..<branch>` must be empty and the branch
must not be checked out elsewhere (`git worktree list`). Otherwise stop and ask the user. Then:

```bash
git worktree add -B <branch> .worktrees/sync-<number> origin/<branch>
cd .worktrees/sync-<number>
git merge --no-ff origin/<major>.x-dev
```

Resolve every file with the playbook in `references/conflict-playbook.md`. Afterwards:

- no conflict markers left: `git diff --check` and `grep -rn '^<<<<<<<' -- <files>`
- no duplicate imports in merged PHP files: `grep -E '^use ' <file> | sort | uniq -d`
- syntax of every merged PHP file: `docker compose exec -T sharing php -l .worktrees/sync-<number>/<path>`
- the tests run in CI after the push; the worktree has no `vendor/` of its own

Commit the merge with a body that lists each conflict and how it was resolved
(`Conflicts resolved:` followed by one line per file).

### 3. Push and check CI

After the user confirmed the push: `git push origin <branch>`, then
`gh pr checks <number> --watch`. If a check fails, read the log (`gh run view <id> --log-failed`),
fix the cause in the same branch with its own commit and push again. Failures that also occur on
the dev branch itself are reported, not fixed here.

### 4. Clean up and report

`git worktree remove .worktrees/sync-<number>` for each branch. Report per pull request: synced,
skipped (clean or up to date), or stopped (with the reason and the files involved).

## Common mistakes

- Merging a branch that merges cleanly "just in case".
- `git checkout --ours/--theirs` on a whole file without reading both diffs.
- Resolving `composer.lock` package blocks by hand instead of regenerating it.
