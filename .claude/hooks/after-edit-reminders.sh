#!/usr/bin/env bash
#
# Claude Code PostToolUse hook for file edits (Edit, Write). Reminds of follow-up steps that are easy to
# forget, once per session and topic:
#   - API contract files changed: regenerate the OpenAPI documents, bump the version of the affected
#     API and commit both (ADR 0008, ADR 0011)
#   - frontend sources changed: rebuild public/build, which is committed and served as is

set -uo pipefail

input=$(cat)
project_dir="${CLAUDE_PROJECT_DIR:-$(pwd)}"
file=$(jq -r '.tool_input.file_path // .tool_response.filePath // empty' <<<"$input")
session=$(jq -r '.session_id // "no-session"' <<<"$input")
relative=${file#"$project_dir"/}

topic=""
context=""
case "$relative" in
    app/Http/Controllers/Api/*|app/Http/Resources/*|app/Http/Requests/Api/*|app/OpenApi/*|routes/api.php)
        topic="api"
        context="API contract file changed (automatic hook): if the contract changed (endpoints, fields, status codes, OpenAPI attributes):
1. Regenerate the documents: docker compose exec sharing php artisan l5-swagger:generate --all, and commit storage/api-docs/*.json.
2. Bump the version in the OA\\Info attribute of the affected API under app/OpenApi/ (minor for additions, major for breaking changes, also for changed status codes, ADR 0011).
3. Every endpoint keeps a description, not only a summary (ADR 0008).
If the contract did not change: nothing to do."
        ;;
    resources/js/*|resources/css/*|vite.config.*|tailwind.config.*|package.json)
        topic="frontend"
        context="Frontend source changed (automatic hook): public/build is committed and served as is, locally and in CI. Rebuild it with docker compose exec sharing npm run build and commit the changed files below public/build in the same pull request."
        ;;
esac
[[ -n "$topic" ]] || exit 0

state_dir="${TMPDIR:-/tmp}/claude-after-edit-reminders/$session"
[[ -f "$state_dir/$topic" ]] && exit 0
mkdir -p "$state_dir" && : >"$state_dir/$topic"

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PostToolUse", additionalContext: $context}}'
exit 0
