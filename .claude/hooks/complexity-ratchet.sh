#!/usr/bin/env bash
#
# Complexity ratchet, Claude Code Pre- and PostToolUse hook for file edits (Edit, Write). Keeps edits of
# app/**/*.php from raising the cognitive complexity of a function, the metric Qlty's maintainability
# check uses (ADR 0014), and points at functions of the touched file that are already too complex.
#
#   pre   measures the file before the edit with `qlty metrics` and remembers the result
#   post  measures again and reports through additionalContext:
#           - functions whose complexity rose
#           - new functions above the threshold
#           - once per file and session, the functions above the threshold (Boy Scout Rule)
#           - functions whose complexity fell, as confirmation
#
# Feedback only, never a block: the edit stays. When qlty is missing or the measurement fails,
# nothing happens.
#
# Configuration (environment variables):
#   CLAUDE_COMPLEXITY_THRESHOLD  cognitive complexity per function (default 15)
#   CLAUDE_COMPLEXITY_DISABLE=1  switch the hook off

set -uo pipefail

mode="${1:-}"
threshold="${CLAUDE_COMPLEXITY_THRESHOLD:-15}"
empty='{}'

[[ "${CLAUDE_COMPLEXITY_DISABLE:-0}" == "1" ]] && exit 0

qlty_bin=$(command -v qlty 2>/dev/null || true)
[[ -z "$qlty_bin" && -x "$HOME/.qlty/bin/qlty" ]] && qlty_bin="$HOME/.qlty/bin/qlty"
[[ -n "$qlty_bin" ]] || exit 0

input=$(cat)
project_dir="${CLAUDE_PROJECT_DIR:-$(pwd)}"
file=$(jq -r '.tool_input.file_path // .tool_response.filePath // empty' <<<"$input")
session=$(jq -r '.session_id // "no-session"' <<<"$input")

case "$file" in
    */vendor/*) exit 0 ;;
    "$project_dir"/app/*.php) ;;
    *) exit 0 ;;
esac
relative=${file#"$project_dir"/}

state_dir="${TMPDIR:-/tmp}/claude-complexity-ratchet/$session"
mkdir -p "$state_dir"
key=$(printf '%s' "$file" | sha1sum | cut -c1-40)

# Prints {"function": cognitive complexity, ...}; a name that occurs twice keeps its higher value.
measure() {
    if [[ ! -f "$file" ]]; then
        printf '%s' "$empty"
        return 0
    fi
    (cd "$project_dir" && "$qlty_bin" metrics --functions --quiet --no-upgrade-check "$relative" 2>/dev/null) \
        | sed 's/\x1b\[[0-9;]*m//g' \
        | awk -F'|' 'NF == 6 && $4 ~ /^[[:space:]]*[0-9]+[[:space:]]*$/ { gsub(/[[:space:]]/, "", $1); print $1 "\t" $4 + 0 }' \
        | jq -R -s 'split("\n") | map(select(length > 0) | split("\t") | {key: .[0], value: (.[1] | tonumber)})
            | group_by(.key) | map({key: .[0].key, value: (map(.value) | max)}) | from_entries'
}

if [[ "$mode" == "pre" ]]; then
    if before=$(measure) && [[ -n "$before" ]]; then
        printf '%s' "$before" >"$state_dir/$key.before"
    else
        rm -f "$state_dir/$key.before"
    fi
    exit 0
fi

[[ "$mode" == "post" ]] || exit 0

after=$(measure) || exit 0
[[ -n "$after" ]] || exit 0

before="$empty"
compare=false
if [[ -f "$state_dir/$key.before" ]]; then
    before=$(cat "$state_dir/$key.before")
    compare=true
    rm -f "$state_dir/$key.before"
fi

scouted=false
[[ -f "$state_dir/$key.scouted" ]] && scouted=true

context=$(jq -rn \
    --argjson before "$before" \
    --argjson after "$after" \
    --argjson threshold "$threshold" \
    --argjson compare "$compare" \
    --argjson scouted "$scouted" \
    --arg file "$relative" '
    def lines($items): $items | map("  - " + .) | join("\n");

    ($after | to_entries) as $functions
    | (if $compare then
        [$functions[] | select($before[.key] != null and .value > $before[.key])
            | "\(.key): \($before[.key]) -> \(.value)"]
       else [] end) as $increased
    | (if $compare then
        [$functions[] | select($before[.key] == null and .value > $threshold) | "\(.key): \(.value)"]
       else [] end) as $newComplex
    | (if $compare then
        [$functions[] | select($before[.key] != null and .value < $before[.key])
            | "\(.key): \($before[.key]) -> \(.value)"]
       else [] end) as $decreased
    | ([$functions[] | select($compare and (($before[.key] == null and .value > $threshold)
            or ($before[.key] != null and .value > $before[.key]))) | .key]) as $reported
    | (if $scouted then [] else
        [$functions | sort_by(-.value)[] | select(.value > $threshold and (.key | IN($reported[]) | not))]
            | .[:5] | map("\(.key): \(.value)")
       end) as $hotspots
    | [
        (if ($increased | length) > 0 then
            "Cognitive complexity rose in \($file) (automatic hook, complexity ratchet, ADR 0014):\n" + lines($increased)
            + "\nAn edit must not raise the complexity of an existing function. Split the logic (private methods, an own service, early returns, lookup tables instead of if or match chains) until it is back at its starting value at most. If the rise is an intermediate step of a larger change, finish it in the next edits."
         else empty end),
        (if ($newComplex | length) > 0 then
            "New functions above the threshold of \($threshold) in \($file):\n" + lines($newComplex)
            + "\nNew functions stay below the threshold; split them up."
         else empty end),
        (if ($hotspots | length) > 0 then
            "Boy Scout note (complexity ratchet): \($file) has functions above a cognitive complexity of \($threshold):\n" + lines($hotspots)
            + "\nWhen you change one of them anyway, lower its complexity as far as the task allows, secured by tests first (ADR 0023). Leave untouched functions alone."
         else empty end),
        (if ($decreased | length) > 0 then
            "Cognitive complexity lowered in \($file), good:\n" + lines($decreased)
         else empty end)
      ]
    | join("\n\n")
') || exit 0

# The Boy Scout note is given once per file and session.
[[ "$scouted" == false ]] && : >"$state_dir/$key.scouted"

[[ -n "$context" ]] || exit 0

jq -n --arg context "$context" '{hookSpecificOutput: {hookEventName: "PostToolUse", additionalContext: $context}}'
exit 0
