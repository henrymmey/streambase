# Phase 01 — Architecture and Technical Decisions

## System overview

Streambase has two independent paths:

- **Control plane:** PHP serves the viewer page, admin interface, authentication, and persistent event settings.
- **Media plane:** OBS publishes to MediaMTX. MediaMTX packages the stream as HLS. Nginx serves HLS resources to browsers.

PHP must not proxy, buffer, transcode, or otherwise handle video bytes.

## Media and request flow

### Publishing
1. OBS connects to the VPS using RTMP.
2. OBS authenticates with a dedicated publishing credential.
3. MediaMTX accepts one publisher on the configured stream path.
4. MediaMTX produces HLS output for that path.

### Viewing
1. A viewer requests the website over HTTPS.
2. PHP renders configured event information.
3. The player requests HLS through a same-origin URL.
4. Nginx proxies media requests to MediaMTX.
5. In protected mode, Nginx uses an authorization subrequest to a private PHP endpoint before serving each playlist or segment.
6. PHP validates the viewer session and returns an allow/deny status. Media bytes flow directly from MediaMTX through Nginx, never through PHP.

All HLS resources—including playlists, segments, and auxiliary resources used by the selected output—must be covered by the access policy.

## Component responsibilities

| Component | Responsibility |
|---|---|
| OBS Studio | Capture, encode, and publish |
| MediaMTX | RTMP ingest, publisher authentication, HLS packaging, stream state |
| Nginx | TLS, routing, static assets, HLS proxying and authorization gate |
| PHP | Pages, sessions, settings, validation, authorization decisions |
| SQLite | Persistent application settings |
| hls.js | Browser HLS playback where native playback is unavailable |

## Application structure

Use a small conventional PHP application with clear separation between HTTP entry points, controllers, services, repositories, templates, and public assets. Keep private application code and runtime data outside the web document root.

A lightweight router or small maintained routing library is acceptable. Do not introduce a full-stack framework by default.

## HLS authorization

Serve HLS through a same-origin Nginx route to avoid unnecessary cross-origin cookie complexity.

In protected mode, use Nginx auth_request or an equivalently secure documented mechanism. The authorization subrequest must pass the viewer session cookie to PHP. The PHP endpoint must return only an authorization status—not a redirect, HTML page, or media response.

The endpoint must:
- Be inaccessible as a normal public page.
- Validate the session using the application's session configuration.
- Deny access by default if validation or the authorization service fails.
- Avoid revealing whether a password or session identifier is valid.

Test master playlists, media playlists, every segment, and any auxiliary HLS resources. Do not rely on hiding URLs or client-side checks.

## Credential boundaries

Keep these independent:
- Administrator password.
- Optional shared viewer password.
- OBS/MediaMTX publishing credential.

Never reuse credentials. Never place the OBS credential in public HTML or JavaScript. Prefer MediaMTX's supported publisher authentication. Keep its API and management interfaces private.

## Configuration and persistence

Persist event-facing settings such as title, description, logo reference, viewer access mode, and viewer password hash in SQLite.

Store administrator password hashes and application secrets securely. Document the initial administrator bootstrap/reset procedure before production use.

Validate uploads server-side, generate safe filenames, and store files in a non-executable directory. Keep secrets and deployment-specific values outside version control.

## Network topology

The public internet should reach only Nginx on ports 80 and 443, plus the RTMP ingest port if required.

- PHP-FPM: private Unix socket or loopback.
- MediaMTX HLS: private interface, reachable by Nginx.
- MediaMTX RTMP: reachable by OBS; restrict where practical.
- MediaMTX API and metrics: private only.
- SQLite and application storage: never web-accessible.

Use HTTPS for the website. RTMP is not encrypted; document this limitation. Consider RTMPS only if the selected deployment and MediaMTX configuration support it reliably.

## Binding decisions

1. One stream path only.
2. PHP owns application behavior; MediaMTX owns media ingest and packaging.
3. HLS is the initial browser delivery protocol.
4. HLS is served through a same-origin Nginx route.
5. Viewer access is public or one shared password.
6. Admin, viewer, and publishing credentials are separate.
7. SQLite is the initial database.
8. No video payload passes through PHP.

## Definition of done

The trust boundaries, request flow, HLS authorization, network exposure, credential separation, and component responsibilities are sufficiently clear to implement without unresolved architectural ambiguity.
