#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for Bash. When a command creates a NEW branch, it reminds of the branch
# convention of ADR 0015: one topic per branch, a type prefix, based on the highest <major>.x-dev
# branch on origin without tracking. Only a real branch creation triggers it (see lib/new-branch.sh);
# the forcing variants -C and -B do not.

set -uo pipefail

command=$(jq -r '.tool_input.command // empty')

# A commit message may contain the same words, a commit never creates a branch.
case "$command" in
    *"git commit"*) exit 0 ;;
esac

# shellcheck source=lib/new-branch.sh
. "$(dirname "${BASH_SOURCE[0]}")/lib/new-branch.sh"
branch=$(new_branch_name "$command")
[[ -n "$branch" ]] || exit 0

dev_branch=$(current_dev_branch)
dev_branch=${dev_branch:-<major>.x-dev}

prefix_ok=0
case "$branch" in
    feature/*|bugfix/*|refactor/*|ci/*|chore/*|docs/*) prefix_ok=1 ;;
esac

base_ok=0
if [[ "$command" == *"--no-track"* && "$command" == *"origin/$dev_branch"* ]]; then
    base_ok=1
fi

if [[ $prefix_ok == 1 && $base_ok == 1 ]]; then
    context="Branch convention (automatic hook): prefix, base and tracking are correct (origin/$dev_branch, --no-track). Make sure the branch holds exactly ONE topic (ADR 0015); several topics belong into separate branches."
else
    context="Branch convention (automatic hook, ADR 0015): a new branch holds ONE topic, carries a type prefix (feature/, bugfix/, refactor/, ci/, chore/, docs/; never fix/) and starts from the highest dev branch WITHOUT tracking: git switch -c <type>/<issue>-<short-description> --no-track origin/$dev_branch (the issue number only when a GitHub issue exists). Tracking a dev branch makes a later plain git push dangerous, and a wrong base pulls foreign commits into the pull request. Never commit directly onto <major>.x or <major>.x-dev. If this branch deliberately starts from another branch (for example to split up a collected branch with cherry-picks): ignore this note."
fi

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
