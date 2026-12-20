# 0022. Dedicated Eloquent Builder Per Model For Complex Queries

## Status

Accepted

## Context

Query building blocks live in two places today. Local scopes sit on the model (16 in total, seven of
them on `Assignment`). More complex conditions are written as closures directly inside repository
methods. This leads to three problems:

- **Models become collection points.** Moving domain logic out of models (ADR 0003) leaves the pure
  filters there under ADR 0021, and models with many scopes stay long.
- **Repositories bundle too much.** A repository method builds the query and runs it. Recurring
  conditions (visible to a user, owned by a team, still available for a channel) are written again per
  method or copied.
- **Complex conditions are hard to test on their own.** A condition buried in a repository method can
  only be tested through the whole method.

Since Laravel 12.19 an attribute binds a dedicated builder to a model:
`#[UseEloquentBuilder(AssignmentBuilder::class)]` (before, `newEloquentBuilder()` had to be
overridden). The builder extends `Illuminate\Database\Eloquent\Builder`; its methods are available on
every query of the model, also statically (`Assignment::query()->available()`). Static analysis reads
the attribute and knows the builder methods without extra `@method` annotations.

## Decision

Reusable and complex query building blocks of a model move into a dedicated Eloquent builder. Like
scopes and repositories, the builder belongs to the data access layer (ADR 0003). This ADR extends
ADR 0021 (rule 7).

### Rules

1. **When a dedicated builder is mandatory:** A model gets a dedicated builder as soon as one of these
   applies:
   - it has more than five local scopes
   - a query condition of the model is needed in more than one repository or service method
   - a condition is complex: nested `where` groups, subqueries (`whereIn` or `whereExists` with a
     closure), `whereHas` across more than one relation, or joins

   Simple conditions used once (`where('status', $status)`) stay in the repository method.
2. **Location and name:** Builders live under `app/Builders/` and are called `<Model>Builder`
   (ADR 0002), for example `App\Builders\AssignmentBuilder`. They are `final`, extend
   `Illuminate\Database\Eloquent\Builder` and are bound on the model with
   `#[UseEloquentBuilder(AssignmentBuilder::class)]`. `newEloquentBuilder()` is not overridden.
3. **Content: only composing the query:** Builder methods restrict, sort or load relations and return
   `$this`, so they can be chained. They do not run the query (`get`, `first`, `paginate`, `count`,
   `exists` stay in the repository), write nothing and call no services. The same rules apply as for
   scopes under ADR 0021: no request, no `Auth::user()`, no state outside the query, typed parameters
   or a DTO.
4. **Method names describe the condition in domain terms, not the SQL:** `available()`,
   `ownedBy(User $user)`, `visibleToChannel(Channel $channel)`. A `where...` prefix is fine when the
   name names the condition in domain terms (not `whereChannelIdNotNull()`). The `scope...` prefix and
   overrides of framework methods with the same name (`where`, `find`, `latest`, ...) are forbidden.
5. **The repository stays the entry point:** Services and use cases keep calling repository methods
   (ADR 0003). The repository combines the builder methods and runs the query.
6. **Scopes move along:** When a model gets a builder, its local scopes move into it as builder methods
   of the same name in the same step. Afterwards the model has no local scopes left, only the builder.
   Callers such as `Assignment::query()->available()` stay unchanged. Global visibility scopes stay
   classes under `app/Scopes/` (ADR 0021, rule 5); they do not belong into the builder.
7. **Conversion with characterization tests:** Introducing a builder is a refactoring under ADR 0023:
   first tests for the existing query behavior, then the move, one pull request per model. New builder
   methods get integration tests against the database (ADR 0001), not tests of the generated SQL.

### Existing code

New models and new complex queries follow this ADR immediately. Existing models are converted when their
scopes or repository queries are changed anyway. `Assignment` met rule 1 (seven local scopes) and was
converted first; its scopes are now in `App\Builders\AssignmentBuilder`. Converting a model is its own
`refactor/` pull request and not part of a feature change.

## Consequences

Positive consequences:

- recurring conditions exist once and are reused instead of copied
- models get shorter; the query vocabulary of a model is in one place
- complex conditions can be tested on their own

Trade-offs:

- one more class per affected model
- the conversion of existing models is a refactoring with characterization tests, not a quick change
