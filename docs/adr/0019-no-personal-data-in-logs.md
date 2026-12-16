# 0019. No Personal Data In Log Entries: Replace It With The Id Before Logging

## Status

Accepted

## Context

Log entries leave the application: they are written to files, collected by log tooling, attached to
error reports and read by people who would never get database access. Personal data in a log entry is
therefore copied to places without the access control, retention and deletion rules that apply to the
database. A user who deletes their account still lives on in old log files.

The application processes personal data of uploaders and channel operators: names, email addresses,
IP addresses and user agents of downloads, the sender addresses of incoming mail, and file names that
users choose themselves. It is tempting to log exactly these values, because they make an entry easy to
read.

ADR 0018 already keeps values out of exception messages. This ADR covers the log entries themselves.

## Decision

1. **Personal data is replaced with an id before logging.** Log entries of the levels `info`,
   `notice`, `warning`, `error` and `critical` contain no personal data. Where an entry concerns a
   person, the log context carries the `user_id` instead of their data. Where it concerns another
   record, its id is logged (`video_id`, `clip_id`, `assignment_id`, `channel_id`, `team_id`,
   `download_id`).

   Personal data in this sense includes in particular:
   - name, email address, IP address, user agent
   - names chosen by users that can identify them, such as original file names of uploads and
     submitter names from the info CSV
   - request and form contents, and complete models or attribute arrays (`toArray()`,
     `$request->all()`), because they can contain any of the above
2. **Ids and non-reversible derivations are allowed.** Besides ids, these may be logged:
   - the domain of an email address, to tell a typo in the domain from a server error
   - a keyed fingerprint (HMAC) of a value, to correlate entries of the same value without knowing it
   - for requests, the names of the fields, never their values

   Such derivations are implemented once in a dedicated class and reused, so that they are tested in
   one place.
3. **Debug entries are exempt.** Entries of the level `debug` serve troubleshooting in development and
   testing and do not fall under rule 1. This requires production to run with `LOG_LEVEL` of at least
   `info` and with `APP_DEBUG` disabled. Whoever enables debug logging in production checks first
   whether personal data reaches the log that way.
4. **Exception messages and exception context follow the same rule.** The exception handler logs both,
   so neither may contain personal data (ADR 0018, rule 2).
5. **Enforcement by review.** There is no automated check yet. Reviews check what reaches the log,
   including values hidden behind neutral names such as `$data`, `$row`, `$from` or `message`. A
   deliberate exception is marked inline with a justification and listed under "Known exceptions".

The activity log (`activity()`) is not a log in the sense of this ADR. It is an audit trail stored in
the database, with its own access control and retention, and may reference the records it audits.

### Known exceptions

| Location | Content | Justification |
|----------|---------|---------------|
| - | - | - |

### Known deviations

| Location | Content | Follow-up |
|----------|---------|-----------|
| `app/Services/Mail/Scanner/Handlers/ReplyHandler.php` (auto-reply) | Email address of the sender in message and context | Log the domain or a fingerprint instead, in its own pull request |

## Rules

1. **Ids instead of personal data in log entries from `info` upwards.**
2. **No whole models, attribute arrays or request contents in log context.**
3. **Derivations only through a shared, tested helper.**
4. **Production runs with `LOG_LEVEL` of at least `info` and `APP_DEBUG=false`.**

## Consequences

Positive consequences:

- log files and error reports no longer copy personal data out of the database's protection
- deleting a user's data does not leave copies in logs
- ids keep entries correlatable with the database for those who are allowed to look

Trade-offs:

- log entries are less readable at first glance; reading them can require a lookup by id
- review has to check what flows into the log, because there is no automated check yet
- the known deviations have to be fixed in follow-up pull requests
