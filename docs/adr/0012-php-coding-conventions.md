# 0012. PHP Coding Conventions

## Status

Accepted

## Context

Several coding conventions are followed in parts of the codebase without being written down. Reviews
then argue about them case by case, and new code follows whichever neighbor it was copied from.

Other ADRs already settle the larger topics: SOLID and design patterns (ADR 0003), exception
hierarchies (ADR 0004) and PHPDoc (ADR 0005). This ADR collects the remaining small, mechanical
conventions so that each of them has one reference.

## Decision

The following conventions apply to all PHP code in this repository, production code and tests alike.

### Line length

A line has at most **120 characters**, including PHPDoc lines and PHP attributes. This is the limit
of PSR-12, which Pint applies as the project preset (`pint.json`). Pint does not wrap long lines by
itself, so long expressions are wrapped by hand like long function calls in PSR-12.

```php
// Wrong: one line far beyond 120 characters
#[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(properties: [new OA\Property(property: 'id', type: 'integer')]))]

// Right: arguments wrapped
#[OA\Response(
    response: 200,
    description: 'Success',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'id', type: 'integer'),
        ],
    ),
)]
```

### `new` without wrapping parentheses

Since PHP 8.4 a method can be chained directly on a `new` expression. The wrapping parentheses are
omitted unless they are needed.

```php
// Wrong
return (new VideoResource($video))->response();

// Right
return new VideoResource($video)->response();
```

### Primary keys through `getKey()`

The primary key of an Eloquent model is read with `getKey()`, not with `->id`.

```php
// Wrong
$video->id

// Right
$video->getKey()
```

`->id` assumes that the key is called `id`. `getKey()` reads the configured key name and stays
correct for models with a different `$primaryKey` or a UUID key. Inside query builders, column names
such as `where('id', ...)` stay as they are; the rule is about reading the value from a model.

### Constructor property promotion

Dependencies and constructor-set properties are declared through constructor property promotion. A
separate property declaration plus an assignment in the constructor is not used.

```php
// Wrong
final class PreviewService
{
    private PreviewRepository $previews;

    public function __construct(PreviewRepository $previews)
    {
        $this->previews = $previews;
    }
}

// Right
final class PreviewService
{
    public function __construct(private readonly PreviewRepository $previews)
    {
    }
}
```

Visibility: `private` for implementation details, `protected` only when subclasses need access,
`public` only when it is part of the contract (for example a readonly DTO). Injected dependencies are
`private readonly` by default.

### Failures are exceptions, not `false`

When a caller has to distinguish success from failure, the failure is signaled with an exception from
the hierarchy of ADR 0004, not with `false` or `null` as an error marker. A `false` return loses the
reason and invites callers to ignore the failure.

```php
// Wrong: false as an error marker
public function connect(string $code): TokenDto|false

// Right: the exception carries the reason
/**
 * @throws DropboxConnectionException when the code cannot be exchanged
 */
public function connect(string $code): TokenDto
```

A `bool` return remains correct for a real yes-or-no question (`isDeletable()`, `hasAccess()`), and
`null` remains correct for "not found" where absence is a normal outcome.

## Rules

1. **Lines up to 120 characters.**
2. **No parentheses around `new` when chaining.**
3. **`getKey()` instead of `->id` on models.**
4. **Constructor property promotion for injected and constructor-set properties.**
5. **Exceptions instead of `false` for failures.**
6. **New and touched code follows these rules.** Existing code is aligned when the file is changed
   (Boy Scout Rule); there is no dedicated rewrite.

## Consequences

Positive consequences:

- one reference for small style questions in reviews
- no silent breakage for models with a non-default primary key
- dependencies are visible at a glance in the constructor
- failures carry their reason and cannot be ignored by accident

Trade-offs:

- existing code deviates and is aligned over time; at the time of writing about 110 lines in 48 files
  of `app/` exceed 120 characters, about 10 places read `->id` from a model and two wrap `new` in
  parentheses
- some existing methods return `bool` for operations that can fail; they move to exceptions when they
  are touched, together with their callers
