# 0025. Per-Account Cloud Storage for an Open Platform

## Status

Proposed (concept for issue #142, not yet binding)

## Context

Issue #142 wants the platform opened to any submitter, with every account bringing its own cloud
storage (Dropbox, Google Drive, OneDrive, S3, Nextcloud and similar). The platform would only steer
and assign; it would not keep video files of its own.

Where things stand today:

- **Registration exists** for the submitter area, and teams with roles already separate whose
  videos a member sees.
- **Storage is global.** A video is uploaded to a local disk, the ingest pipeline computes the
  hash, generates the clip previews locally and then moves the file to the one remote disk chosen
  in the `default_file_system` setting (`UploadVideoToDropboxStep`). Each video records its `disk`
  and `path`, so a per-video location is already possible in the data model.
- **Channels download through the platform.** Single downloads and ZIP packages are read from the
  video's disk and streamed or packed on the server.
- **Retention is enforced by the platform.** Finished videos are soft-deleted and their files are
  purged after the retention period.

"No files on the platform" collides with three of these: previews and hashing need the file locally
for a while, ZIP packages are built on the server, and purging a file in someone else's cloud needs
write access to it.

## Decision (proposed)

1. **Storage connections belong to a team, not to a single user.** Teams already own the shared
   video pool, so a family shares one cloud. A team can hold several connections and marks one as
   the upload target.
2. **One connection model behind the existing disk abstraction.** A `storage_connections` table
   holds provider, display name, encrypted credentials (OAuth refresh token or access keys), status
   and last check. At runtime a connection is turned into a disk on demand, so the pipeline keeps
   working with `disk` and `path` as today; `videos.disk` refers to the connection instead of a
   config key.
3. **Providers in stages.** First S3 compatible storage and WebDAV (covers Nextcloud), both with
   mature adapters and no app review. Dropbox second, reusing the existing integration. Google
   Drive and OneDrive last, because their OAuth apps need a verification process and their
   adapters are less mature.
4. **"No permanent files" instead of "no files".** Uploads, hashing and preview generation keep a
   short-lived local working copy that is deleted after ingest. Previews are small and stay on the
   platform. Channel downloads are redirected to a short-lived signed link of the provider where
   possible, otherwise streamed through. ZIP packages are built in a temporary file and removed
   after download, as today.
5. **Health checks and failure handling.** A scheduled check tests every connection. An expired or
   revoked one is marked broken, the team is notified, its videos are not offered to channels until
   it works again, and uploads are blocked with a clear message.
6. **Gate for opening the platform.** Accounts without a working connection can sign in and set
   one up, nothing else. Opening registration to everyone is a separate switch, turned on only after
   the connection flow and the health checks are in place.

## Consequences

- Legal: the platform no longer hosts most files, but still processes them (working copies,
  previews, download streaming). The privacy notice and the data processing terms need updating.
- Retention: purging after the retention period becomes a delete call to the team's provider. If it
  fails, the video is flagged and retried; a provider that refuses deletes must be reported to the
  team.
- Cost: storage cost moves to the teams; transfer cost on the platform stays for streamed
  downloads.
- Testing: every provider needs a fake adapter for the suite and a manual check against the real
  service.
- Suggested order of work, each step its own pull request: connection model and S3/WebDAV
  connections, per-video disk resolution in the pipeline, health checks and notifications, download
  redirects, further providers, then the registration switch.
- Open before acceptance: whether the existing global storage stays as a fallback for teams without
  their own cloud, and who may manage connections inside a team (owner only or every member).
