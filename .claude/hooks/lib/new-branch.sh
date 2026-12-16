#!/usr/bin/env bash
#
# Shared helpers for the PreToolUse hooks that react to branch work (branch-convention-reminder.sh,
# issue-before-branch.sh, pr-format-reminder.sh).
#
# new_branch_name "<bash command>" prints the name of the branch the command creates, or nothing when
# it creates none. Options before or between the arguments and chained commands are recognized, e.g.:
#   git checkout -q -b <name> origin/4.x-dev
#   git -C <path> switch --no-track -c <name> origin/4.x-dev
#   git switch --create=<name>
#   git checkout -qb <name>
#   git fetch && git switch -c <name>
# The forcing variants -B and -C (worktree and sync tooling) are left out on purpose.
#
# current_dev_branch prints the highest <major>.x-dev branch on origin (ADR 0015), e.g. 4.x-dev, or
# nothing when none is known locally.

new_branch_name() {
    printf '%s\n' "$1" | awk '
        BEGIN { RS = "&&|[|][|]|[;|\n]" }
        {
            n = split($0, t, /[[:space:]]+/)
            sub_cmd = ""
            for (i = 1; i <= n; i++) {
                if (t[i] == "") { continue }
                if (sub_cmd == "") {
                    if (t[i] == "git") { git_seen = 1; continue }
                    if (git_seen && (t[i] == "checkout" || t[i] == "switch")) { sub_cmd = t[i] }
                    continue
                }
                name = ""
                if (sub_cmd == "switch" && t[i] ~ /^--create=/) {
                    name = substr(t[i], 10)
                } else if (sub_cmd == "switch" && (t[i] == "--create" || t[i] ~ /^-[a-zA-Z]*c$/)) {
                    name = t[i + 1]
                } else if (sub_cmd == "checkout" && t[i] ~ /^-[a-zA-Z]*b$/) {
                    name = t[i + 1]
                }
                if (name != "") {
                    gsub(/["\047]/, "", name)
                    print name
                    exit
                }
            }
            git_seen = 0
        }
    '
}

current_dev_branch() {
    git -C "${CLAUDE_PROJECT_DIR:-.}" for-each-ref --format='%(refname:lstrip=3)' 'refs/remotes/origin/*.x-dev' 2>/dev/null \
        | sort -V | tail -n 1
}
