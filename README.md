[![CI](https://github.com/N3XT0R/dashclip-delivery/actions/workflows/core-branches.yml/badge.svg)](https://github.com/N3XT0R/dashclip-delivery/actions/workflows/core-branches.yml)
[![Maintainability](https://qlty.sh/gh/N3XT0R/projects/dashclip-delivery/maintainability.svg)](https://qlty.sh/gh/N3XT0R/projects/dashclip-delivery)
[![Code Coverage](https://qlty.sh/gh/N3XT0R/projects/dashclip-delivery/coverage.svg)](https://qlty.sh/gh/N3XT0R/projects/dashclip-delivery)
[![Security Rating](https://sonarcloud.io/api/project_badges/measure?project=N3XT0R_dashclip-delivery&metric=security_rating)](https://sonarcloud.io/summary/new_code?id=N3XT0R_dashclip-delivery)
[![Latest Stable Version](https://poser.pugx.org/n3xt0r/dashclip-delivery/v/stable)](https://packagist.org/packages/n3xt0r/dashclip-delivery)
[![Latest Unstable Version](https://poser.pugx.org/n3xt0r/dashclip-delivery/v/unstable)](https://packagist.org/packages/n3xt0r/dashclip-delivery)
![License](https://img.shields.io/badge/license-AGPL--3.0%20%2F%20Commercial-blue)

# Dashclip-Delivery

> **Notice**
>
> Starting with **v4.0**, this project follows a **Domain-Driven Design (DDD)** light architecture.
>
> Learn more about Domain-Driven Design:  
> https://domainlanguage.com/ddd/

## Project Description

**Dashclip-Delivery** is a neutral, multi-channel submission and distribution system for dashcam and other
user-generated video content.  
It is designed for people who regularly submit the same videos to multiple YouTube channels and need a reliable,
automated workflow for managing, tracking, and distributing their content.

Instead of acting as an upload portal for a single channel, Dashclip-Delivery provides an independent,
automated delivery pipeline that serves both submitters and channel operators:

- Videos arrive through the web upload, the REST API, a WebDAV folder or Dropbox and are automatically deduplicated.
- All clips are processed, previewed, and stored on a configurable storage backend.
- Content is then **fairly distributed** to participating channels based on quotas, weighting, and availability.
- Channels receive signed, time-limited offer links and can download clips individually or as ZIP bundles.
- All downloads, returns, expirations, and interactions are logged for full transparency.

Dashclip-Delivery is ideal for **multi-channel submitters**, **YouTube channel operators**, and anyone who needs a
structured, automated, and privacy-conscious distribution workflow.  
A versioned REST API (`/api/v1`) is available for external automations and custom integrations, see
[REST API](#rest-api).

---

## Features

- **Ingest & Deduplication**  
  Recursive scanning (local or Dropbox) with SHA-256 hashing to prevent duplicate video entries.

- **Fair Distribution Engine**  
  Weighted round-robin assignment with optional weekly quotas to ensure balanced distribution across all channels.

- **Offer & Notification System**  
  Automatic emails with signed offer links, reminder notifications, and detailed logging of all mail events.

- **Offer Page & Downloads**  
  Channels can preview clips, download individual videos, or generate ZIP packages including a metadata `info.csv`.

- **Preview Generation**  
  Automatic MP4 preview creation via FFmpeg with configurable compression and scaling.

- **Dropbox Integration**  
  OAuth-based linking with automatic token refresh and support for large uploads.

- **Return Workflow**  
  Channels can decline or return unwanted clips; the system logs all decisions and redistributes clips if necessary.

- **REST API**  
  Versioned endpoints for submitters and channel operators, secured with OAuth 2.0 access tokens.

- **Full Audit Logging**  
  Every action—from ingest to distribution, downloads, returns, and mail events—is recorded for complete transparency.

## Prerequisites

- PHP 8.5
- Composer
- Node.js & npm (for building assets)
- FFmpeg and FFprobe 9.x (the Docker image ships 9.1). FFmpeg 7.1, as packaged by Debian 13,
  only works with `FFMPEG_VERIFY_VERSION=false` in `.env`; otherwise preview generation fails
  with "FFmpeg 9.0 or later is required".
- A Laravel-supported database (e.g., MySQL/MariaDB, as in `.env.example`, or SQLite)
- Optional: Dropbox app with Client ID and Secret

## Installation

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan storage:link --relative
php artisan migrate
```

`storage:link` publishes uploaded files such as channel logos. Without it they are stored
but never reachable over the web.

## Useful Commands

| Command                             | Description                                                |
|-------------------------------------|------------------------------------------------------------|
| `php artisan assign:distribute`     | Distributes videos to channels.                            |
| `php artisan notify:offers`         | Sends offer links via email.                               |
| `php artisan assign:expire`         | Marks expired assignments and temporarily blocks channels. |
| `php artisan dropbox:refresh-token` | Refreshes the Dropbox token.                               |
| `php artisan weekly:run`            | Runs the weekly cycle: assign uploaders, expire, distribute, mark distributed videos, notify. |

## REST API

The API is split into three areas. Each area has its own interactive documentation, and the page
`/api-docs` of a running instance links to all of them.

| Area             | Audience                                          | Endpoints                                              | Documentation                         |
|------------------|---------------------------------------------------|--------------------------------------------------------|---------------------------------------|
| Authentication   | Every API client                                  | `/oauth/authorize`, `/oauth/token`, `/oauth/device/*`  | `/api/documentation/authentication`   |
| Submitter        | People who upload videos and manage their teams   | `/api/v1/videos`, `/api/v1/teams`                      | `/api/documentation/submitter`        |
| Channel operator | Channels that receive, download or return offers  | `/api/v1/offers`, `/api/v1/channels`                   | `/api/documentation/channel-operator` |

Clients first obtain an access token through the authentication area (OAuth 2.0 with authorization
code, client credentials, refresh token or device flow) and send it as a bearer token to the other
areas. The OpenAPI files are kept in [`storage/api-docs`](storage/api-docs).

## Documentation

Detailed explanations of structure and usage can be found in the [`docs`](docs) directory:

- [Overview](docs/README.md)
- [Setup](docs/setup.md)
- [Tools](docs/tool.md)
- [Workflow](docs/workflow.md)
- [Deployment](docs/deployment.md)
- [Filesystem](docs/filesystem.md)

## Tests

This project is tested with BrowserStack.

Local unit and feature tests:

```bash
composer test
```

## License

This project is dual-licensed:

- **[AGPL-3.0-or-later](LICENSE)** - Free for open source use
- **[Commercial License](COMMERCIAL.md)** - For proprietary use

See the respective license files for details.

**Contact for commercial licensing:** info@php-dev.info

## Copyright

Copyright (c) 2025 Ilya Beliaev
This project includes code licensed under AGPL-3.0.
