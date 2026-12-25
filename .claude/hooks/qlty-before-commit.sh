#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for `git commit`. Runs the Qlty smell check on the staged PHP files of
# app/ and hands the findings to the agent (ADR 0014): findings of a file must not grow, blocking
# findings are resolved before the pull request counts as done, and findings of touched files are
# reduced where the commit allows it (Boy Scout Rule). Feedback only, the commit is not blocked.
# Without qlty or without staged app/ files nothing happens.

set -uo pipefail

command=$(jq -r '.tool_input.command // empty')
commit_pattern='(^|[;&|[:space:]])git[[:space:]]+([^;&|]*[[:space:]])?commit([[:space:]]|$)'
[[ "$command" =~ $commit_pattern ]] || exit 0

cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0

qlty_bin=$(command -v qlty 2>/dev/null || true)
[[ -z "$qlty_bin" && -x "$HOME/.qlty/bin/qlty" ]] && qlty_bin="$HOME/.qlty/bin/qlty"
[[ -n "$qlty_bin" ]] || exit 0

mapfile -t files < <(git diff --cached --name-only --diff-filter=ACMR 2>/dev/null | grep -E '^app/.*\.php$')
[[ ${#files[@]} -gt 0 ]] || exit 0

# The whole project is analyzed (about two seconds), because duplication is only found when both
# locations are part of the run, and with paths Qlty only reports files changed against upstream.
# The output is then reduced to the blocks of the staged files, and within them to the finding lines:
# the numbered code excerpts Qlty prints below a finding would flood the context.
staged_list=$(printf '%s\n' "${files[@]}")
findings=$("$qlty_bin" smells --all --quiet --no-upgrade-check 2>/dev/null \
    | sed 's/\x1b\[[0-9;]*m//g' \
    | grep -vE '^[[:space:]]*$|^[[:space:]]+[0-9]+[[:space:]]|^[[:space:]]+\[hid [0-9]+ additional lines\]' \
    | awk -v list="$staged_list" '
        BEGIN { n = split(list, names, "\n"); for (i = 1; i <= n; i++) { staged[names[i]] = 1 } }
        /^[^[:space:]]/ { keep = ($0 in staged) }
        keep { print }
    ' \
    | head -n 60)
[[ -n "$findings" ]] || exit 0

context="Qlty findings in the staged files (automatic hook, ADR 0014):
$findings

Findings of a file must not grow through this branch. New findings are resolved before the commit; existing ones of the touched files are reduced where it does not blow up the commit, secured by tests (ADR 0023). Excludes or raised thresholds are no way out. If the findings existed before and are out of scope for this commit: nothing to do."

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
