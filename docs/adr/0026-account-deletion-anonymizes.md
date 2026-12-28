# 0026. Account Deletion Anonymizes Instead of Removing the User Row

## Status

Proposed (issue #584)

## Context

People can delete their account themselves. Almost everything in the database refers to a user
directly or through a team, and the foreign keys cascade: removing the user row removes their teams,
the teams' videos, and with them every offer and download. Channels would lose the record of what
they received and when.

## Decision

`AccountDeletionService` keeps the user row as an empty shell and removes everything that points to a
person. The shell cannot sign in: it has a random password, no roles, no passkeys and an address under
`.invalid`.

| Data | What happens | Why |
| --- | --- | --- |
| Name, address, language, sign-in times, second factors | replaced or removed at once | personal data |
| Passkeys, tokens, roles, WebDAV accounts, channel access | removed at once | access |
| Notifications, preferences, channel applications, exports | removed at once | personal data |
| Mail log: address, subject and content | removed at once, status and time stay | delivery statistics |
| Activity log: recorded values | removed at once, event and time stay | audit trail |
| Videos without an open or picked-up offer | deleted, files purged after the retention period | not needed |
| Videos with an open offer | kept until the offer ends, then deleted by `accounts:finish-deletions` | promise to the channel |
| Videos a channel picked up | kept without submitter, files follow the normal retention | proof of delivery |
| Offers and downloads | kept without submitter | proof of delivery |
| Teams with other members | must be handed over or emptied first | shared work |
| Channels the person managed | stay | belong to the channel team |

Not covered: server logs and backups, which expire on their own, and text a person typed into fields
that are kept, such as the description of a video a channel already downloaded.

## Retention duties

The application stores no invoices, payments or contracts, so nothing here is kept because of tax or
commercial law. Offers and downloads are kept as proof of who received which clip. Whether that
interest, and the retention periods in the privacy policy, hold up legally is for the operator to
confirm.

## Consequences

- New tables with personal data must be added to `AccountRepository`, for deletion and for the export.
- Code that lists users has to expect rows with `anonymized_at` set.
- Administrators cannot delete themselves; this keeps the platform from losing its last administrator.
