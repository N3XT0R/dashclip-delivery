---
name: prune-merged-branches
description: Use when the user wants to clean up local git branches whose remote branch is gone after a merge, e.g. "gemergte Branches löschen", "lokale Branches aufräumen", "verwaiste Branches entfernen", "welche Branches können weg".
---

# Prune merged local branches

## Overview

Deletes local branches whose pull request was merged and whose remote branch was deleted
afterwards, **without** destroying work that was never merged.

## The trap

`git merge-base --is-ancestor <branch> origin/<base>` is the obvious "is it merged?" check, and it
often answers no for merged branches: commits added after the merge, merges of the dev branch into
the topic branch and squashed Dependabot merges give other SHAs. Two wrong conclusions follow:

- too careful: merged branches count as unmerged and stay forever
- too bold: "remote gone" alone is taken as proof and `git branch -D` destroys unmerged commits

**Rule:** a branch is only deleted when its remote is gone **and** the merge is verified.

## Verification

1. `git merge-base --is-ancestor <branch> origin/<base>` for one of the long-lived branches
   (every `<major>.x-dev`, `<major>.x` and `main`), or
2. GitHub knows a merged pull request with this head branch whose head commit equals the local
   tip, or contains it (`gh pr list --state merged --head <branch> --json number,headRefOid`).

If neither holds, the branch is kept and reported as "unverified", never deleted.

## Run

Always a dry run first, then delete deliberately after the user confirmed the list:

```bash
bash .claude/skills/prune-merged-branches/scripts/prune_merged_branches.sh
bash .claude/skills/prune-merged-branches/scripts/prune_merged_branches.sh --delete
```

The script runs `git fetch --prune`, skips branches checked out in a worktree and the protected
branches (`main`, `*.x`, `*.x-dev`), deletes with `git branch -D` and prints the SHA of each deleted
branch for recovery (`git branch <name> <sha>`). Without `gh` only the ancestor check applies, so
more branches end up "unverified".

## Quick reference

| Situation | Result |
|---|---|
| remote branch still exists | kept (active) |
| checked out in a worktree | skipped |
| protected branch | skipped |
| remote gone, ancestor of a long-lived branch | deleted |
| remote gone, merged pull request with the same or a newer head | deleted |
| remote gone, no proof of a merge | kept, "unverified": check by hand |
