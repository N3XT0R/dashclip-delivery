#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for file edits (Edit, Write). On a refactor/ branch, before production code
# (app/) is changed, it reminds of ADR 0023: a refactoring starts with characterization tests that pin
# the current behavior and stay unchanged and green throughout. The note is given once per session and
# file, so that a refactoring of many small steps is not flooded with it.

set -uo pipefail

input=$(cat)
project_dir="${CLAUDE_PROJECT_DIR:-$(pwd)}"
target=$(jq -r '.tool_input.file_path // empty' <<<"$input")
session=$(jq -r '.session_id // "no-session"' <<<"$input")

case "$target" in
    */vendor/*) exit 0 ;;
    "$project_dir"/app/*) ;;
    *) exit 0 ;;
esac

branch=$(git -C "$project_dir" symbolic-ref --quiet --short HEAD 2>/dev/null) || exit 0
case "$branch" in
    refactor/*) ;;
    *) exit 0 ;;
esac

state_dir="${TMPDIR:-/tmp}/claude-refactor-reminder/$session"
marker="$state_dir/$(printf '%s' "$target" | sha1sum | cut -c1-40)"
[[ -f "$marker" ]] && exit 0
mkdir -p "$state_dir" && : >"$marker"

context="Refactoring check (automatic hook, ADR 0023): you are changing ${target#"$project_dir"/} on the refactor/ branch $branch. Before the first structural step:
1. Make sure the observable behavior of the code being replaced is covered by tests, feature tests first (HTTP, Filament pages, Livewire), because they survive the refactoring unchanged.
2. Missing tests are characterization tests: written against the UNCHANGED code, capturing what it does today (also odd behavior), green on the old code, and proven to turn red on a deliberate change. They go into their own commit before the first refactoring commit.
3. During the refactoring, assertions of existing and new tests are not changed, weakened, skipped or removed. If a test turns red, correct or revert the step, never the test. If that is not possible, stop and report it.
4. Bugs found on the way are reported, not fixed in this branch (separate bugfix/ pull request).
5. Record the baseline run and the final run (command, number of tests, result) for the pull request.
If the code is already covered this way, or this is no behavior-preserving refactoring: nothing to do."

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
