#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for Bash. When a release-relevant branch (feature/, bugfix/, refactor/)
# is created without an issue number in its name, it asks to look for the matching GitHub issue first,
# so that the pull request, the commits and the release can refer to it (ADR 0015, ADR 0007).
#
# It never creates an issue by itself: an issue is public project content, so a new one is only opened
# after the user agreed. chore/, ci/ and docs/ branches, branches that already carry a number and the
# forcing variants -C and -B do not trigger it.

set -uo pipefail

command=$(jq -r '.tool_input.command // empty')

case "$command" in
    *"git commit"*) exit 0 ;;
esac

# shellcheck source=lib/new-branch.sh
. "$(dirname "${BASH_SOURCE[0]}")/lib/new-branch.sh"
branch=$(new_branch_name "$command")
[[ -n "$branch" ]] || exit 0

case "$branch" in
    feature/*|bugfix/*|refactor/*) ;;
    *) exit 0 ;;
esac

# <type>/<issue>-<short-description>
if [[ "$branch" =~ ^[a-z]+/[0-9]+- ]]; then
    exit 0
fi

context="Release-relevant branch ($branch) without an issue number (automatic hook, ADR 0015). Before working on it:
1. Look for the matching GitHub issue: gh issue list --state open --search \"<keywords>\" (or ask the user for the number).
2. If one exists, name the branch <type>/<issue>-<short-description>. When it was already created, rename it before the first push: git branch -m $branch <type>/<issue>-<short-description>.
3. If none exists, ask the user whether one should be opened. Only after a clear yes: gh issue create, following the templates in .github/ISSUE_TEMPLATE (bug_report, feature_request). Never open an issue without asking.
4. Commits and the pull request then refer to the issue (for example Closes #<issue> in the pull request description).
If the user deliberately works without an issue: go on without it and do not mention this again."

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
