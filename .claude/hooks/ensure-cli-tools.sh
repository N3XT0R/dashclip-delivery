#!/usr/bin/env bash
#
# Claude Code SessionStart hook. Checks the tools the project hooks and workflows rely on and tells the
# user how to install what is missing. It installs nothing itself, because that needs root.
#   jq      every project hook reads its input with it; without it the hooks stay silent
#   gh      pull requests, issues and CI status
#   docker  all project commands run in the sharing container (AGENTS.md)
#   qlty    static analysis and the complexity ratchet (ADR 0014)
# When everything is present and the container runs, it stays silent.
#
# No `set -e`: the presence checks fail legitimately when a tool is missing.

set -uo pipefail

cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0

have() {
    command -v "$1" >/dev/null 2>&1
}

missing=()
hints=""

if ! have jq; then
    missing+=("jq")
    hints+=$'\n\nMISSING: jq, read by every project hook. Install: sudo apt-get install -y jq'
fi
if ! have gh; then
    missing+=("gh")
    hints+=$'\n\nMISSING: gh (GitHub CLI), used for pull requests, issues and CI status. Install: https://cli.github.com, then once: gh auth login'
fi
if ! have docker; then
    missing+=("docker")
    hints+=$'\n\nMISSING: docker, all project commands run in the sharing container (see docs/setup.md).'
elif [[ -z "$(docker compose ps --status running --services 2>/dev/null | grep -x sharing)" ]]; then
    missing+=("sharing container not running")
    hints+=$'\n\nThe sharing container is not running. Start it: docker compose up -d'
fi
if ! have qlty && [[ ! -x "$HOME/.qlty/bin/qlty" ]]; then
    missing+=("qlty")
    hints+=$'\n\nMISSING: qlty, used for static analysis and the complexity check after edits. Install: https://docs.qlty.sh/cli/quickstart'
fi

[[ ${#missing[@]} -eq 0 ]] && exit 0

message="Tool check (automatic SessionStart hook):$hints
Commands can be run from the prompt with '! <command>'."
context="Tool check: missing or not ready: ${missing[*]}. Do not attempt steps that depend on them; point the user to the installation notes instead."

if have jq; then
    jq -n --arg message "$message" --arg context "$context" \
        '{systemMessage: $message, hookSpecificOutput: {hookEventName: "SessionStart", additionalContext: $context}}'
else
    # Without jq only plain text is possible; SessionStart adds stdout to the context.
    printf '%s\n%s\n' "$message" "$context"
fi
exit 0
