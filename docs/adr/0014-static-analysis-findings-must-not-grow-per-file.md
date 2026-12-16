# 0014. Static Analysis Findings Must Not Grow Per File

## Status

Accepted

## Context

Static analysis runs through Qlty (`.qlty/qlty.toml`). Its maintainability check reports structure
and duplication smells (complexity, long methods, many parameters, similar code) for the files under
`app/`, and the Qlty bot comments on every pull request with the findings it introduces. The local CLI
(`qlty smells --all`, `qlty check`) shows the same findings before a push.

The codebase carries existing findings. A gate that demanded zero findings would block unrelated
work; no rule at all lets new findings pile up unnoticed. Configuration that hides findings (new
`exclude_patterns`, raised smell thresholds) would make the numbers look better without improving
the code.

ADR 0010 already applies the Boy Scout Rule to test coverage. This ADR applies it to static analysis.

## Decision

**A change must not increase the static analysis findings of the files it touches.** For every
touched file the Boy Scout Rule applies: introduce no new finding and, where the effort is
reasonable, fix existing findings of exactly that file along the way. Over time the total number of
findings only goes down.

Concretely:

- Before a pull request is reported as done, the Qlty comment on the pull request is read and every
  blocking finding it lists is resolved.
- Locally, `qlty check` or `qlty smells` on the changed paths shows findings before the push.
- Findings are fixed in the code. They are not hidden by widening `exclude_patterns`, adding
  `[[exclude]]` blocks or raising smell thresholds.
- An exclusion is only acceptable for code that is declarative by nature and where the finding cannot
  be fixed without hurting readability, such as the OpenAPI attribute metadata of the API
  controllers. Every exclusion is justified in a comment in `.qlty/qlty.toml` and in the pull request
  that adds it.

## Rules

1. **No new findings on touched files.**
2. **Blocking findings are resolved before a pull request counts as done.**
3. **Configuration does not hide findings.** Exclusions and thresholds only change with a written
   justification.
4. **Existing findings are fixed where reasonable.** Fixing every old finding of a large file is not
   required in an unrelated change; a refactoring for it follows ADR 0023.

## Consequences

Positive consequences:

- static quality improves steadily even without a hard zero-findings gate
- review discussions about style are replaced by a measurable rule
- exclusions stay rare, visible and justified

Trade-offs:

- an extra check per change (local run or reading the pull request comment)
- fixing existing findings in large files can grow a change; that is why it is "where reasonable" and
  not mandatory
