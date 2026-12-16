#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for `gh pr create` and `gh pr edit`.
#   - Blocks `gh pr create` while the current branch does not exist on origin yet, because the pull
#     request would otherwise be opened from a stale or missing remote branch.
#   - Reminds of the expected pull request shape: base branch, Conventional Commits title, the issue
#     reference, how to test, coverage and the changelog fragment.
# Reading commands (gh pr view, gh pr list, gh pr checks) do not trigger it.

set -uo pipefail

command=$(jq -r '.tool_input.command // empty')

case "$command" in
    *"git commit"*) exit 0 ;;
esac

pr_pattern='(^|[;&|[:space:]])gh[[:space:]]+pr[[:space:]]+(create|edit)([[:space:]]|$)'
[[ "$command" =~ $pr_pattern ]] || exit 0
action=${BASH_REMATCH[2]}

cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0
# shellcheck source=lib/new-branch.sh
. "$(dirname "${BASH_SOURCE[0]}")/lib/new-branch.sh"
dev_branch=$(current_dev_branch)
dev_branch=${dev_branch:-<major>.x-dev}

if [[ "$action" == "create" && "$command" != *"--head"* ]]; then
    branch=$(git symbolic-ref --quiet --short HEAD 2>/dev/null)
    if [[ -n "$branch" ]] && ! git ls-remote --exit-code --heads origin "$branch" >/dev/null 2>&1; then
        reason="The branch $branch does not exist on origin yet. Push it first (git push -u origin $branch), then run gh pr create again."
        jq -n --arg reason "$reason" '{hookSpecificOutput: {hookEventName: "PreToolUse", permissionDecision: "deny", permissionDecisionReason: $reason}}'
        exit 0
    fi
fi

context="Pull request format (automatic hook): the pull request is written in English and follows the project conventions.
- Base branch: $dev_branch (--base $dev_branch). Release branches (<major>.x) and main only get pull requests for releases and merges between them (ADR 0015).
- Title: a Conventional Commits header (ADR 0007), e.g. feat(api): ..., fix(webdav): ..., docs(adr): ...
- Description: what changes and why; Closes #<issue> when a GitHub issue exists; for refactorings the restructured code and the securing tests with baseline and final run (ADR 0023).
- How to test: first manually (click path in the application with the expected result), then automated (the docker compose exec sharing ... test command, number of tests, result).
- Mention coverage of the changed files (ADR 0010), resolved Qlty findings (ADR 0014) and the changelog fragment in .changes/unreleased/ (ADR 0009), or why none is needed.
- Placeholders instead of real values (<host>, <id>, <token>), never secrets or personal data.
If the description already meets this: nothing to do and nothing to report."

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
