#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for Bash. All project commands (tests, Artisan, Pint, Composer, npm) run
# inside the sharing container (AGENTS.md). When such a command is started on the host, this hook
# reminds of `docker compose exec sharing ...`. It only adds context and blocks nothing.

set -uo pipefail

command=$(jq -r '.tool_input.command // empty')

case "$command" in
    *"git commit"*|*"gh pr "*|*"gh issue "*) exit 0 ;;
    *"docker compose exec"*|*"docker exec"*|*"docker compose run"*) exit 0 ;;
esac

project_pattern='(^|[;&|[:space:]])(php[[:space:]]+artisan|(\./)?vendor/bin/[a-z]|composer[[:space:]]+[a-z]|npm[[:space:]]+(run|ci|install|exec|test)|npx[[:space:]])'
[[ "$command" =~ $project_pattern ]] || exit 0

context="Host execution detected (automatic hook, AGENTS.md): project commands run inside the sharing container, never on the host. Use docker compose exec sharing <command>, e.g. docker compose exec sharing php artisan test --compact <path>, docker compose exec sharing vendor/bin/pint --dirty, docker compose exec sharing npm run build. Add -T when no terminal is attached. If the command already runs in the container: ignore this note."

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
