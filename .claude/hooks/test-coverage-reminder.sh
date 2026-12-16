#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for `git commit`. When the commit contains production code (app/), it
# reminds of ADR 0010: every PHP file a branch adds or modifies leaves with 100% line coverage, through
# tests that follow ADR 0001. The note is stronger when app/ changes without any change below tests/.

set -uo pipefail

command=$(jq -r '.tool_input.command // empty')
commit_pattern='(^|[;&|[:space:]])git[[:space:]]+([^;&|]*[[:space:]])?commit([[:space:]]|$)'
[[ "$command" =~ $commit_pattern ]] || exit 0

cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0
staged=$(git diff --cached --name-only --diff-filter=ACMR 2>/dev/null)

app_files=$(grep -E '^app/.*\.php$' <<<"$staged" || true)
test_files=$(grep -E '^tests/.*\.php$' <<<"$staged" || true)
[[ -n "$app_files" ]] || exit 0

measure="Measure it for the affected tests: docker compose exec -T -e XDEBUG_MODE=coverage sharing vendor/bin/phpunit --coverage-text <test files> and read the lines of the changed files."

if [[ -n "$test_files" ]]; then
    context="Test coverage (automatic hook, ADR 0010): this commit changes production code and tests. Every PHP file in app/ that the branch adds or modifies must reach 100% line coverage, also for lines the branch did not touch, through tests of the right layer (ADR 0001: Unit, Integration, Feature; Mockery or fakes from tests/Support, no PHPUnit doubles). $measure"
else
    context="Test coverage (automatic hook, ADR 0010): this commit changes production code (app/) but NO tests (tests/). Every PHP file in app/ that the branch adds or modifies must reach 100% line coverage. If the existing tests already cover the changed files fully (for example a pure rename or removal of dead code), nothing is to do. Otherwise add the missing tests (layer per ADR 0001) and include them in this commit. $measure"
fi

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
