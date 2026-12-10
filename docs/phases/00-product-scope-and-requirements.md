# Phase 00 — Product Scope and Requirements

## Purpose

Streambase is a reusable, self-hosted platform for broadcasting one live event to viewers in a web browser.

A broadcaster uses OBS Studio to publish to a VPS. Viewers open a branded website and watch the live stream. An administrator configures the event presentation and chooses whether viewing is public or requires one shared password.

The initial use case is a school concert, but the product must contain no school-, venue-, or event-specific assumptions.

## Product goals

1. Publish one live stream from OBS with minimal operational effort.
2. Provide reliable browser playback.
3. Allow event title, logo, and description to be changed without code edits.
4. Support public and shared-password viewer access.
5. Keep administrator access separate from viewer access.
6. Be straightforward to deploy and operate on a self-managed VPS.
7. Keep the implementation maintainable and suitable for AI-assisted development.

## Explicit non-goals

Do not implement multiple streams, viewer accounts, roles, payments, ticketing, chat, reactions, video-on-demand libraries, automatic recording, adaptive multi-bitrate transcoding, native mobile apps, complex analytics, or personal viewer tracking.

Do not create abstractions for these non-goals pre-emptively.

## Roles

**Administrator**
- Signs in through a dedicated admin login.
- Updates event branding and descriptive content.
- Selects public or password-protected viewer access.
- Changes the shared viewer password.
- Views stream status and OBS connection instructions.

**Viewer**
- Opens the viewer URL.
- Watches immediately in public mode.
- Enters the shared password in protected mode.
- Does not need an account or profile.

**Broadcaster**
- Uses OBS Studio to publish.
- Uses a dedicated publishing credential, unrelated to admin or viewer credentials.

## Functional requirements

### Viewer
- Display configured event title, logo, and description.
- Display one video player.
- Clearly communicate live, offline, loading, and playback-error states.
- Work on current desktop and mobile browsers.
- Use HLS for browser delivery.
- Never expose RTMP publishing credentials.

### Access
- Public mode allows viewing without a password.
- Protected mode requires viewer authentication before playlists and media segments are served.
- Switching modes requires no source-code change.
- Protect the media resources themselves, not merely the HTML page.

### Administration
- Require administrator authentication.
- Edit title, description, and logo.
- Select viewer access mode and set the shared password.
- Display OBS connection details only to authenticated administrators.
- Show stream status where technically available.

## Non-functional requirements

- Security-sensitive operations are server-side.
- Passwords are stored as hashes, never plaintext.
- Production session cookies use secure settings.
- Inputs and uploaded files are validated.
- Public pages reveal no secrets, internal paths, or administrative details.
- Logs exclude passwords, session IDs, and publishing credentials.
- Services recover automatically after process restarts.
- Documentation distinguishes implemented behavior from planned behavior.

## Initial technical direction

- PHP 8.4 or newer, subject to supported-version verification when implementation begins.
- Composer, PSR-4 autoloading, and PSR-12 style.
- SQLite through PDO for the initial single-instance deployment.
- MediaMTX for RTMP ingest and HLS output.
- Nginx as public HTTPS reverse proxy and HLS access gate.
- PHP-FPM.
- hls.js, with native HLS where supported.
- Plain CSS and small amounts of JavaScript; no frontend framework without a demonstrated need.
- Docker Compose or systemd deployment. Select one primary production path in Phase 01.

## Definition of done

The product boundary, roles, credential separation, access modes, non-goals, and testable requirements are understood and reflected in later phase specifications.
