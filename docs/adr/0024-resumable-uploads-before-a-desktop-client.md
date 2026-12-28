# 0024. Resumable Uploads Before a Desktop Client

## Status

Proposed (evaluation for issue #528, not yet binding). Steps 2 and 3 and the pause of the WebDAV scan are
implemented in `ResumableUploadService` and `IngestWebDavCommand`; the reference client (step 4) is not.

## Context

Regular submitters want to pick a local folder, have finished dashcam files picked up and continue
after a dropped connection. Issue #528 asks which existing interfaces allow resuming, which platform
comes first and whether a separate client is needed at all.

Today there are three ways in, none of them resumable:

| Way in | Transfer | Resume after a drop | Duplicates on retry |
|---|---|---|---|
| Upload form in the submitter area | one browser request per file | no, starts from zero | prevented later by the file hash during ingest |
| REST API `POST /api/v1/videos` | one multipart request per file | no, starts from zero | same as above |
| WebDAV folder, scanned every 15 minutes | ZIP files written by the WebDAV client | depends on the client | same as above |

The WebDAV scan queues every `.zip` it finds and does not check whether the file is still being
written. A slow transfer that is still running during a scan can be picked up half finished.

The file hash check in the ingest pipeline already stops the same file from becoming two videos.
What is missing is a transfer that survives a drop without sending the whole file again. A desktop
client alone would not fix that: it would have to re-send from zero through the same endpoints.

## Decision (proposed)

1. **No native desktop client for now.** Its value depends on a resumable server interface, and
   the folder use case is already partly covered by WebDAV.
2. **Make the REST API upload resumable first.** Add an upload session endpoint that accepts the
   file in chunks (`POST` creates a session with size and hash, `PATCH` appends a chunk at an
   offset, `HEAD` reports the stored offset, the last chunk hands the file to the existing upload
   use case). An open standard such as the tus protocol is preferred over an own format, so
   existing client libraries work. Sessions expire after a fixed time and count against the
   submitter's quota while open.
3. **Duplicate protection by idempotency.** The client sends the file hash when it opens the
   session. A second session for a hash that is already uploaded or in progress returns the
   existing one instead of a new upload.
4. **Then a small reference client.** Once the endpoint exists, a folder watcher can be a thin,
   cross-platform tool on top of the public API (OAuth login, files are only read, never moved or
   changed, watching and account connection can be switched off separately). Windows first, since
   most dashcam software and SD card readers in the target group run there; macOS second.

## Consequences

- The upload form can use the same chunked endpoint later, so large files in the browser profit
  too.
- Storage for unfinished sessions needs a cleanup job and a size limit per account.
- A desktop client stays an optional follow-up and can be built by third parties against the
  documented API.
- Independent of this decision, the WebDAV scan should skip files that changed in the last few
  minutes, so unfinished transfers are not ingested.
- Chosen for now: tus 1.0.0, parts of any size the web server accepts, sessions live 24 hours after the last
  part, five unfinished ones per account.
- Open before acceptance: whether the WebDAV way in stays
  supported once the API is resumable.
