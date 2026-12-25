#!/usr/bin/env bash
#
# Deletes local branches whose remote branch is gone AND whose merge is verified. Dry run by default.
#
# A merge counts as verified when the branch tip is an ancestor of a long-lived branch (main, *.x,
# *.x-dev on origin), or when GitHub knows a merged pull request from this branch whose head commit
# contains the local tip. The ancestor check alone misses branches merged after further commits or
# through a squash, hence the pull request fallback.
#
# Usage:
#   bash prune_merged_branches.sh            # dry run: shows what would be deleted
#   bash prune_merged_branches.sh --delete   # deletes, printing the SHA for recovery

set -uo pipefail

do_delete=0
case "${1:-}" in
    --delete) do_delete=1 ;;
    --help|-h) sed -n '2,13p' "$0"; exit 0 ;;
    "") ;;
    *) echo "Unknown option: $1" >&2; exit 2 ;;
esac

echo "==> git fetch --prune origin"
git fetch --prune origin --quiet || { echo "fetch failed" >&2; exit 2; }

mapfile -t long_lived < <(git for-each-ref --format='%(refname:short)' \
    'refs/remotes/origin/main' 'refs/remotes/origin/*.x' 'refs/remotes/origin/*.x-dev')
worktree_branches=$(git worktree list --porcelain | sed -n 's#^branch refs/heads/##p')
have_gh=0
command -v gh >/dev/null 2>&1 && gh auth status >/dev/null 2>&1 && have_gh=1

is_protected() {
    [[ "$1" == "main" || "$1" =~ ^[0-9]+\.x(-dev)?$ ]]
}

# Prints how the merge of $1 is verified: ancestor, pr or no.
verify_merged() {
    local branch=$1 base head
    for base in "${long_lived[@]}"; do
        if git merge-base --is-ancestor "refs/heads/$branch" "$base" 2>/dev/null; then
            echo "ancestor"
            return
        fi
    done
    if [[ $have_gh == 1 ]]; then
        while IFS= read -r head; do
            [[ -n "$head" ]] || continue
            if git cat-file -e "$head" 2>/dev/null \
                && git merge-base --is-ancestor "refs/heads/$branch" "$head" 2>/dev/null; then
                echo "pr"
                return
            fi
        done < <(gh pr list --state merged --head "$branch" --json headRefOid --jq '.[].headRefOid' 2>/dev/null)
    fi
    echo "no"
}

deleted=0
unverified=0
echo "==> Candidates"
printf '%-12s %-9s %s\n' "ACTION" "MERGE" "BRANCH"
while IFS= read -r branch; do
    [[ -n "$branch" ]] || continue
    is_protected "$branch" && continue
    if grep -qxF "$branch" <<<"$worktree_branches"; then
        printf '%-12s %-9s %s\n' "skip-wt" "-" "$branch"
        continue
    fi
    # The remote branch still exists: active work, leave it alone.
    git show-ref --verify --quiet "refs/remotes/origin/$branch" && continue

    merged=$(verify_merged "$branch")
    if [[ "$merged" == "no" ]]; then
        printf '%-12s %-9s %s\n' "KEEP" "unverif." "$branch"
        unverified=$((unverified + 1))
        continue
    fi
    sha=$(git rev-parse --short "refs/heads/$branch")
    if [[ $do_delete == 1 ]]; then
        if git branch -D "$branch" >/dev/null 2>&1; then
            printf '%-12s %-9s %s (was %s)\n' "DELETED" "$merged" "$branch" "$sha"
            deleted=$((deleted + 1))
        else
            printf '%-12s %-9s %s\n' "ERROR" "$merged" "$branch"
        fi
    else
        printf '%-12s %-9s %s (%s)\n' "would-delete" "$merged" "$branch" "$sha"
        deleted=$((deleted + 1))
    fi
done < <(git for-each-ref --format='%(refname:short)' refs/heads/)

echo
if [[ $do_delete == 1 ]]; then
    echo "Deleted: $deleted   Kept (unverified): $unverified"
    echo "Recovery: git branch <name> <sha> (SHAs above, also in git reflog)"
else
    echo "Dry run. Would delete: $deleted   Kept (unverified): $unverified"
    echo "Run again with --delete to delete."
fi
[[ $have_gh == 0 ]] && echo "Note: gh is missing or not logged in, only the ancestor check was used."
[[ $unverified -gt 0 ]] && echo "'unverified' = remote gone, but no merge provable: check by hand, do NOT delete blindly."
exit 0
