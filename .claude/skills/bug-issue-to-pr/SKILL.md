---
name: bug-issue-to-pr
description: Use when the user wants an open GitHub bug issue worked off end to end (understand it, fix it in a bugfix branch, open a pull request that closes the issue), e.g. "nimm den nächsten Bug", "arbeite Issue #123 ab", "fix den neuesten Bug aus GitHub".
---

# Bug issue to pull request

## Overview

Takes one open bug from GitHub issues, fixes it in its own branch with a regression test and opens
a pull request that closes the issue. If the issue is not clear enough, nothing is fixed: the open
questions go to the user in the chat.

The dialog is in the user's language; code, branch names, commits and the pull request are in
English. Issues are public: nothing is written to an issue without the user's explicit consent.

## Preconditions (check, do not assume)

1. `gh auth status` succeeds; otherwise ask the user to run `gh auth login`.
2. `git status --porcelain` is empty; otherwise ask what to do with the changes.
3. `git fetch origin --prune`; the base is the highest `<major>.x-dev` branch (ADR 0015).

## Phase 1: choose and understand the issue

If the user named an issue, take it. Otherwise:

```bash
gh issue list --state open --label bug --json number,title,createdAt,assignees,labels \
  --jq 'sort_by(.createdAt) | reverse'
```

Take the newest one that is neither assigned to someone else nor linked to an open pull request
(`gh pr list --search "<number> in:body"`). Read it completely: `gh issue view <number> --comments`,
including linked issues.

Verify in the code what the issue describes: the affected classes, the actual behavior, whether a
test already covers it. Present to the user compactly: number and title, the core of the problem,
the affected code locations (verified, not guessed), the planned fix, its size, and open
assumptions.

**Checkpoint 1: wait for the user's go before changing code.**

### Unclear issue

If the issue is not clear enough for a responsible fix: no branch, no fix, no comment on the
issue. First answer what the code can answer, then put the remaining questions to the user, each
with enough context and, where sensible, a recommendation. Only if the user explicitly asks for it,
a question goes to the issue author as a comment (`gh issue comment`), shown to the user first.

## Phase 2: fix

- Branch: `git switch -c bugfix/<number>-<short-description> --no-track origin/<major>.x-dev`.
- Fix the cause, not the symptom, with the smallest change inside the scope of the issue. Anything
  beyond it is collected and proposed at the end, not fixed along the way.
- Follow the ADRs, especially 0001 (test layers), 0003 (layers), 0004 (exceptions), 0010
  (coverage of changed files), 0018 and 0019.
- First a regression test that fails without the fix, then the fix. A deliberate check that the
  test turns red without the fix is part of the work.
- A changelog fragment of type `fixed` (skill `changelog`), worded for users, without personal
  data from the issue.
- Run the affected tests in the container (`docker compose exec -T sharing php artisan test
  --compact <paths>`) and Pint. Red gates are not bypassed; if something stays red, stop and
  report.
- Commit: `fix(<area>): <what was fixed>` (ADR 0007), with `Refs #<number>` in the body.

## Phase 3: pull request

Prepare the description in English and show it before sending:

```markdown
Closes #<number>

**Problem:** <symptom and cause, with the code locations>
**Fix:** <what changed, per file or layer>
**Behavior change:** <what changes for users or API clients, or why nothing breaks>

## How to test
- Manually: <click path with the expected result; placeholders like <host>, <id> instead of real values>
- Automated: <test command, number of tests, which ones were red before the fix>

<Observations deliberately not fixed, risks, open questions: only if there are any>
```

**Checkpoint 2: wait for the user's go, then push and open the pull request.**

```bash
git push -u origin HEAD
gh pr create --base <major>.x-dev --title "fix(<area>): <what was fixed>" --body-file <file> \
  --assignee @me --label bug
```

The merge is done by the user. Report the pull request URL and anything left open.

## Privacy

Issues can contain names, email addresses, IP addresses, file names or log excerpts of real users.
Such data is not copied into branch names, commits, code, tests, fixtures, the changelog or the
pull request. Log excerpts are cleaned before use, test data comes from factories.
