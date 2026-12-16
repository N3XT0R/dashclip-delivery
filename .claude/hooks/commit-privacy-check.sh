#!/usr/bin/env bash
#
# Claude Code PreToolUse hook for `git commit`. Protects against committing secrets and personal data.
#   - Blocks the commit when it contains an environment file with real values (.env, .env.*), except
#     the tracked templates .env.example and .env.testing, or a private key.
#   - Otherwise reminds to check the staged diff for secrets and personal data, and for log entries
#     that would carry personal data (ADR 0019).

set -uo pipefail

command=$(jq -r '.tool_input.command // empty')
commit_pattern='(^|[;&|[:space:]])git[[:space:]]+([^;&|]*[[:space:]])?commit([[:space:]]|$)'
[[ "$command" =~ $commit_pattern ]] || exit 0

cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0
git_dir=$(git rev-parse --git-dir 2>/dev/null) || exit 0
[[ -f "$git_dir/MERGE_HEAD" ]] && exit 0

staged=$(git diff --cached --name-only --diff-filter=ACMR 2>/dev/null)
[[ -n "$staged" ]] || exit 0

forbidden=$(grep -E '(^|/)\.env(\..+)?$' <<<"$staged" | grep -vE '(^|/)\.env\.(example|testing)$' || true)
# The diff is collected first: grep -q in a pipe would end git with SIGPIPE, which pipefail turns into
# a failed match.
added_lines=$(git diff --cached -U0 2>/dev/null | grep -E '^\+' || true)
keys=""
if grep -qE -- '-----BEGIN ([A-Z]+ )?PRIVATE KEY-----' <<<"$added_lines"; then
    keys=yes
fi

if [[ -n "$forbidden" || -n "$keys" ]]; then
    reason="Commit blocked (automatic privacy and secret check):"
    [[ -n "$forbidden" ]] && reason+=" environment files with real values are staged ($(tr '\n' ' ' <<<"$forbidden")); unstage them with git restore --staged <file>."
    [[ -n "$keys" ]] && reason+=" the staged diff contains a private key; remove it from the change."
    jq -n --arg reason "$reason" '{hookSpecificOutput: {hookEventName: "PreToolUse", permissionDecision: "deny", permissionDecisionReason: $reason}}'
    exit 0
fi

context="Privacy and secret check before the commit (automatic hook): look through the staged diff (git diff --cached) for
(a) secrets: passwords, API keys, tokens, OAuth client secrets, values from .env, also in .env.testing, fixtures and seeders;
(b) personal data of real people: names, email addresses, IP addresses, phone numbers, also in test data, CSV examples and screenshots (use factories and example.com addresses instead);
(c) log entries that would carry personal data: from level info upwards only ids such as user_id or video_id, no names, emails, IPs, request contents or whole models (ADR 0019).
If something is found: do not commit; remove it or replace it with a placeholder. If the diff is clean: nothing to do and nothing to report."

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PreToolUse", additionalContext: $context}}'
exit 0
