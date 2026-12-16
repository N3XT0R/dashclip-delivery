# 0013. Evaluate Extracting Functionality Into Own Packages

## Status

Accepted

## Context

Part of the application's functionality lives in separately released packages of the same author,
among them `n3xt0r/laravel-webdav-server`, `n3xt0r/laravel-webdav-server-filament`,
`n3xt0r/filament-passport-ui`, `n3xt0r/laravel-passport-authorization-core`,
`n3xt0r/laravel-passport-modern-scopes` and `n3xt0r/laravel-changelog-fragments`. They are developed
in their own repositories and consumed through Composer.

New or extended functionality tends to land in the application even when it belongs to one of these
packages, for example a workaround for a package bug or a feature the package would need anyway. The
result is duplicated logic, workarounds that outlive the bug, and a blurred package boundary.

The opposite mistake is expensive as well: extracting too early costs a cross-repository workflow
(package pull request, release, version bump in the application) and, once released, changes to the
package's data model can require migrations in every consumer.

Both mistakes can be avoided when the question is decided consciously and against criteria.

## Decision

For new or substantially extended functionality, design and review explicitly check whether it
belongs into one of the own packages instead of the application. The guideline is not "always
extract"; the criteria below decide.

### Extract into a package when

- the logic is a concept of an existing package (WebDAV, Passport authorization, OAuth client UI,
  changelog fragments)
- the logic is a fix or missing feature of a package; bugs are fixed at the source, not worked around
  in the application
- the logic is used, or will predictably be used, by more than one application
- it can be cut cleanly without forcing a dependency on application concepts (videos, offers,
  channels) into the package

### Keep it in the application when

- it is application-specific orchestration or has only one consumer
- it is tightly coupled to the application's domain
- the cross-repository effort clearly exceeds the benefit for now

### Integration without changing a package

When the application only needs to extend a package's behavior, it uses the package's extension
points (configuration, plugin callbacks, render hooks, events, container bindings, overridable
translations and views) instead of copying package code. If no fitting extension point exists, adding
one to the package is preferred over a copy in the application.

### Timing and layering

- The decision is made **before merge and release**. Moving logic or changing a package's data model
  after a release causes migrations in every consumer.
- A package stays free of application concepts. The application composes the package with its
  application-specific knowledge.

## Rules

1. **The question is asked.** Pull requests that add or extend functionality touching a package's
   concern state whether it stays in the application or goes into the package, and why.
2. **Package bugs are fixed in the package.** A workaround in the application is temporary, references
   the package issue and is removed with the package release that fixes it.
3. **Extension points before copies.** Package code is never copied into the application to change it.

## Consequences

Positive consequences:

- package logic is reused instead of duplicated, and package boundaries stay stable
- fixes reach every consumer of a package
- workarounds in the application stay visible and temporary

Trade-offs:

- the cross-repository workflow (package pull request, release, version bump) is planned in from the
  start instead of being an afterthought
- the guideline requires judgment; the criteria above are the measure, not a mechanical rule
