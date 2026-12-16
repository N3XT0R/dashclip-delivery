# 0011. REST Conventions And HTTP Status Codes

## Status

Accepted

## Context

The application offers a versioned REST API (`/api/v1`) for videos, offers, channels and teams. It is
used by external clients that cannot ask how a special case was meant. Clients depend on predictable
status codes and error bodies:

- a success must never hide an error behind `200 OK`
- client errors and server errors must be distinguishable
- a client must not need implicit knowledge about individual endpoints

ADR 0008 defines how operations are documented. This ADR defines which status codes and error shapes
the documented operations return.

## Decision

HTTP status codes are used with their meaning from RFC 9110. The status code describes the outcome on
the protocol level; the body carries the details.

### Successful requests

| Case                                          | Status code      |
|-----------------------------------------------|------------------|
| Resource or list read                         | `200 OK`         |
| Resource created                              | `201 Created`    |
| Resource updated, response with body          | `200 OK`         |
| Resource updated or action done, without body | `204 No Content` |
| Resource deleted                              | `204 No Content` |
| Work accepted and continued asynchronously    | `202 Accepted`   |

`200 OK` is only returned when the request was processed successfully, both technically and in terms
of the domain.

### Client errors

| Case                                                              | Status code                |
|-------------------------------------------------------------------|----------------------------|
| Malformed request, unknown filter, sort or include parameter      | `400 Bad Request`          |
| Not authenticated                                                 | `401 Unauthorized`         |
| Authenticated, but missing the ability or scope for the operation | `403 Forbidden`            |
| Resource does not exist or is not visible to the caller           | `404 Not Found`            |
| Request conflicts with the current state of the resource          | `409 Conflict`             |
| Request body or parameters fail validation                        | `422 Unprocessable Entity` |
| Rate limit exceeded                                               | `429 Too Many Requests`    |

Notes for this application:

- Validation runs through form requests and answers with Laravel's `422` body (`message`, `errors`).
- Unknown filters and sorts are rejected by the query builder with `400`; this is intended and
  documented.
- A record that exists but belongs to another user or team returns `404`, not `403`, so the API does
  not reveal which ids exist. `403` is reserved for operations the caller may not perform at all.
- A domain rule that blocks an otherwise valid request, such as deleting a video that still has
  active offers, returns `409` with a message that names the reason.

### Server errors

| Case                             | Status code                 |
|----------------------------------|-----------------------------|
| Unexpected error                 | `500 Internal Server Error` |
| Dependency temporarily missing   | `503 Service Unavailable`   |

### Error bodies

- Every error response under `api/*` is JSON (`shouldRenderJsonWhen` in `bootstrap/app.php`).
- Error bodies carry at least a human-readable `message`; validation errors add `errors` keyed by
  field.
- Error messages contain no internal details: no stack traces, SQL, class names or values of other
  users.

### Deleting

- A successful `DELETE` returns `204 No Content` without a body.
- Deleting a resource that does not exist or is not visible returns `404 Not Found`.

## Rules

1. **Status code matches the outcome.** No error is answered with a `2xx` code.
2. **Domain errors are `4xx`, technical errors are `5xx`.** A domain exception that the caller can
   resolve maps to a `4xx` code; it never surfaces as a `500`.
3. **Foreign records are `404`.** Records outside the caller's visibility are treated as missing.
4. **Every code is documented.** Every status code an operation can return beyond the obvious ones is
   named in its OpenAPI description (ADR 0008).
5. **New endpoints follow this ADR immediately.** Existing endpoints that deviate are aligned when
   they are touched; a change of a status code is an API contract change and bumps the API version
   in the OpenAPI info.

## Consequences

Positive consequences:

- predictable, standard API behavior
- simpler client implementations
- a clear line between errors the client can fix and errors it cannot

Trade-offs:

- defining a new endpoint takes a little more thought about its failure cases
- aligning an existing endpoint can be a breaking change for clients and needs a version bump

## References

- RFC 9110, HTTP Semantics: https://datatracker.ietf.org/doc/html/rfc9110
- MDN, HTTP response status codes: https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status
