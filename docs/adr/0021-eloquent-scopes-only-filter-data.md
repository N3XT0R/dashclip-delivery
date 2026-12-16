# 0021. Eloquent Scopes Only Filter Data: No Domain Logic, No Request, No Instance State

## Status

Accepted

## Context

ADR 0003 places business behavior in services and use cases and data access in repositories. Models
keep relations, casts, scopes and simple accessors. What a scope may do was left open.

At the time of writing there are 16 local scopes in `app/Models`, seven of them on `Assignment`
(`available`, `downloaded`, `expired`, `returned`, ...). All of them use the `scope` prefix, most of
them are `public`. There are no global scopes yet. One scope reads instance state:
`User::scopeIsOwnTeam()` falls back to `$this->getKey()`, but a scope runs on the builder's model, an
empty instance, not on the user the caller means.

Laravel offers several forms for scopes: local scopes as `scopeX` methods or with the `#[Scope]`
attribute, global scopes as classes bound with `#[ScopedBy]`, and a dedicated builder per model with
`#[UseEloquentBuilder]`. These forms change **where** a scope lives, not **what** it may do.

## Decision

Scopes belong to the data access layer. The same rules apply to them as to repositories under
ADR 0003: they filter data, they decide nothing about the domain.

### Rules

1. **Only filtering, sorting, eager loading:** A scope restricts the query, sorts it or loads relations
   (`where`, `whereHas`, `orderBy`, `with`). It calls no services, sends nothing, writes nothing and
   throws no domain exceptions.
2. **No request in a scope:** A scope receives no `Request` and reads no request data (also not
   through `request()`). Filter values arrive as typed parameters or as a DTO from the caller.
3. **No instance state, no implicit identity:** A local scope does not use `$this` as a domain
   reference and does not read `Auth::user()` or `Filament::getTenant()`. Who is meant is passed as a
   parameter (for example `ownedBy(User $user)`, `visibleTo(Team $team)`).
4. **Permissions are decided elsewhere:** Which data a user may see is decided by a policy, a service
   or a repository method. A local scope only applies the restriction it is given as a filter.
5. **Exception for global visibility scopes:** A global scope under `app/Scopes/` that enforces
   visibility per authenticated user or tenant may read the authenticated user or tenant, because only
   then the restriction applies to every query, even when a caller forgets it. For such scopes:
   - they read no request data (`request()`, query parameters, headers)
   - they are stateless; Laravel creates them with `new` without dependency injection and keeps the
     instance per model, so state in properties would leak between users in long-running workers
   - they fetch no services through `app()`; what a service computes today is expressed as a subquery
   - they are security-relevant: every change needs a test that proves the visibility per role
6. **Called only from repositories or services:** Controllers, Filament resources and Livewire
   components do not chain scopes themselves when a repository method exists for the query
   (ADR 0003). A scope that only one repository needs is built there as a query method instead of on
   the model. Filament's `modifyQueryUsing()` may call a scope when it only narrows the resource's own
   table query.
7. **Form: PHP attributes are mandatory for new scopes:**
   - **Local scopes** are declared with `#[Scope]` (`Illuminate\Database\Eloquent\Attributes\Scope`),
     not with the `scope` prefix. The method is named like the call (`available`, not
     `scopeAvailable`) and is `protected`. Only then the call always runs through Eloquent; a `public`
     method would be called directly on a model instance and bypass the query.
   - **Global scopes** are classes under `app/Scopes/` bound with `#[ScopedBy([...])]`, not added with
     `static::addGlobalScope(new ...)` in `booted()`. Closures are not used as global scopes.
   - When a model gets a dedicated builder and what goes into it is defined in ADR 0022. With the
     builder, the local scopes of the model move into it.

### Existing code

Existing scopes that break rules 1 to 6 are moved: filter logic into a repository or service with typed
inputs, permission logic into a policy or service. The only known case, `User::scopeIsOwnTeam()`
(instance state as fallback), had no callers and was removed. Pure filter scopes stay on the model and
are converted to `#[Scope]` the next time they are changed (Boy Scout Rule), together with their callers
and `@method` annotations.

## Consequences

Positive consequences:

- scopes stay small, predictable filters that can be reused without surprises
- request handling, identity and permissions stay in the layers that own them and can be tested there
- `protected` scopes with `#[Scope]` can no longer be called around Eloquent by accident

Trade-offs:

- callers have to pass the user, team or filter values explicitly
- existing scopes deviate in form and are converted over time
