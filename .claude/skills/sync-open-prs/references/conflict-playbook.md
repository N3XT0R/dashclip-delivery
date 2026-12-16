# Conflict playbook: merging the dev branch into a pull request branch

Guiding question for every conflict: **what did the branch want, what did the dev branch want, and
how do both hold at once?** The merge must neither undo an intention of the branch nor lose
anything from the dev branch.

## Per file

1. Merge base: `MB=$(git merge-base HEAD origin/<major>.x-dev)`
2. Read both sides: `git diff $MB HEAD -- <file>` and `git diff $MB origin/<major>.x-dev -- <file>`
3. Apply the matching pattern below, write the file, check markers:
   `grep -c '^<<<<<<<' <file>` must be `0`
4. `git add <file>`

## Patterns

| Situation | Resolution |
|---|---|
| Both sides add `use` imports at the same place | Keep both, sorted alphabetically. Then count each import (`grep -c '\bName\b'`); one that occurs only once is unused and goes. |
| Both sides add the same import at different places (no conflict) | Git merges cleanly, PHP fails fatally. After every merge: `grep -E '^use ' <file> \| sort \| uniq -d` on all merged PHP files. |
| One side removes an import, the other adds one next to it | Drop the removed one (its class is usually gone), keep the new one. Check that the removed class really no longer exists. |
| The branch deletes a method, the dev branch changes it or its neighbor | The method stays deleted; take the neighbor's changes from the dev branch. Search callers first (`grep -rn <method> app tests database routes`); report remaining callers to the user. |
| The branch deletes methods, the dev branch adds new ones in the same area | Take the dev side and remove only the methods the branch deleted on purpose. New methods stay, especially those an interface requires. |
| Both sides change the same method | Combine both intentions; if the dev branch holds the reviewed version of the same change, take it and keep the branch's other additions. Name it in the commit body. |
| Both sides add constructor parameters | Keep both, in the same order in the class, its container binding and every `new Class(` call (`grep -rn 'new Class(' app tests`). |
| Both sides append tests at the end of a test class | Keep both blocks and the imports of both sides. |
| `.changes/unreleased/<branch>.xml` | Fragments belong to their branch; keep the branch's own fragment. Fragments the dev branch moved into `.changes/<version>/` stay there. |
| `lang/de/*.php` and `lang/en/*.php` | Keep the keys of both sides; the same key with different text is a real conflict, ask the user. |
| `composer.json` | Both changes; packages the dev branch removed stay removed. |
| `composer.lock`, conflict only in `content-hash` | Take the dev side, then regenerate the hash: `docker compose exec -T sharing composer update --lock --no-install --no-scripts --no-interaction`. The diff may only show the hash line. |
| `composer.lock`, conflict in package blocks | Never merge by hand. Take the dev side, then `docker compose exec -T sharing composer update <package> --no-install` against the merged `composer.json`; report it to the user. |
| `public/build`, `public/css/filament`, `public/js/filament` | Generated. Take the dev side, then rebuild (`npm run build` or `php artisan filament:upgrade` in the container) and commit the result. |
| `storage/api-docs/*.json` | Generated. Take either side, then `php artisan l5-swagger:generate --all` in the container. |
| add/add conflict (both created the same file) | Take the more complete or reviewed version (usually the dev branch) and add what the other side needs. Check callers of both sides. |

## Never

- `git checkout --ours/--theirs` on a whole file without having read both diffs.
- Commenting out conflict markers or overwriting files with the dev version.
- Committing the merge without the `Conflicts resolved:` notes.
- Force-push, rebase or amend on a pushed state.
