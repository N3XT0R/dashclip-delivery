#!/usr/bin/env bash
#
# Claude Code PostToolUse hook for file edits (Edit, Write). Formats an edited PHP file of the project
# with Pint inside the sharing container, so that the commit check of check-commit-conditions.sh does
# not fail on style later. vendor/ and files outside the project are left alone. When the container is
# not running, nothing happens.

set -uo pipefail

input=$(cat)
project_dir="${CLAUDE_PROJECT_DIR:-$(pwd)}"
file=$(jq -r '.tool_input.file_path // .tool_response.filePath // empty' <<<"$input")

case "$file" in
    */vendor/*|*/storage/*|*/bootstrap/cache/*) exit 0 ;;
    "$project_dir"/*.php) ;;
    *) exit 0 ;;
esac

cd "$project_dir" || exit 0
docker compose exec -T sharing vendor/bin/pint --quiet "${file#"$project_dir"/}" >/dev/null 2>&1 || true
exit 0
