# Streambase

Streambase is a reusable, self-hosted, single-channel live-streaming platform for broadcasting one event to viewers in a browser.

OBS Studio publishes to the VPS over RTMP. MediaMTX accepts the stream and creates HLS output. Nginx exposes the application and same-origin HLS route, while PHP owns application behavior, authentication, settings, and HTML rendering.

## Product scope

- One administrator, one broadcaster, and public or password-protected viewers.
- Configurable event title, logo, and description.
- Public viewing or one shared viewer password.
- Separate administrator, viewer, and OBS publishing credentials.
- Browser playback through HLS on desktop and mobile.
- Clear live, offline, loading, and playback-error states.

Streambase does not include multiple streams or tenants, viewer accounts, chat, recording, payments, ticketing, analytics, adaptive transcoding, or native mobile applications.

## Architecture boundaries

- PHP must not proxy or buffer media payloads.
- MediaMTX owns RTMP ingest and HLS packaging.
- Nginx serves the application and protected, same-origin HLS resources.
- MediaMTX management interfaces and private application data stay off the public internet.
- Secrets and runtime data remain outside version control.

## Local development

Requirements:

- Docker Desktop or Docker Engine with Compose
- A 32-character-or-longer application key

From a clean checkout:

```bash
cp .env.example .env
# Replace APP_KEY in .env with a unique random value.
docker compose up --build
```

Open `http://localhost:8080/health`. The JSON health response should be
`{"status":"ok"}` when the PHP application and SQLite database are available.

## Authentication bootstrap

Set `ADMIN_PASSWORD` in `.env` to a unique password of at least 12 characters.
The application stores only a PHP `password_hash()` value in SQLite. For a
pre-generated credential, set `ADMIN_PASSWORD_HASH` instead. Do not set both:
the hash takes precedence only while the administrator hash is missing.

Open `http://localhost:8080/admin/login` to sign in. The session cookie is
HTTP-only and is marked Secure when `APP_URL` uses HTTPS. Administrator sessions
expire after 30 minutes idle or 8 hours absolute. Logout invalidates the session.

To recover administrator access, stop the application and replace the
`admin_password_hash` setting in the private SQLite database, or remove that
setting and restart with a new `ADMIN_PASSWORD`. Never edit or publish a real
password or hash outside the private deployment environment.

## Event administration

After signing in, use `/admin` to configure the event title and description,
upload or remove a logo, select public or password-protected viewing, and set
or change the shared viewer password. Text is escaped on output and updates
are validated and protected with CSRF tokens. A password is required before
protected viewing can be enabled; leaving the password field empty keeps the
current password. New viewer passwords must be 12–72 bytes. Changing one
revokes existing viewer sessions.

Logos must be PNG or JPEG, no larger than 2 MB, and no wider or taller than
3,000 pixels or 6 million pixels total. PHP decodes and re-encodes each image
as PNG, assigns a random filename, and stores it in the private
`streambase_uploads` volume outside the web document root. Nginx serves only
that read-only logo volume; scripts and user-supplied paths are not served.
The admin page shows active, offline, or unknown MediaMTX status, plus the OBS
server URL and fixed stream key. Publishing credentials remain in private
deployment configuration and are never rendered by the application.

## Viewer access

The default mode is public. Use the admin page to select protected mode and
set the shared password. Viewer passwords are stored only as secure PHP
password hashes.

Viewer sessions expire after 30 minutes idle or 8 hours absolute. Changing the
viewer password hash immediately revokes existing viewer unlock sessions.

Nginx sends every `/hls/stream/*` request, including playlists and media segments,
to `/hls/auth` with the original cookie. The PHP authorization endpoint returns
only a status code; public mode returns 204 and protected mode returns 204 only
for a valid viewer session. Any authorization failure or unavailable PHP/FastCGI
fails closed and Nginx denies HLS delivery.

In local or testing mode, `http://localhost:8080/health/stream` reports whether
the fixed `live/stream` MediaMTX path is active. This route is disabled outside
local and testing environments.

For direct PHP development on a host with PDO SQLite enabled:

```bash
composer install
cp .env.example .env
# Replace APP_KEY and set local absolute paths in .env.
composer migrate
php -S 127.0.0.1:8080 -t public public/index.php
```

The built-in PHP server supports the application routes and safely serves
generated event-logo PNGs from the private upload directory. It does not provide
Nginx's HLS proxy or MediaMTX; use Docker Compose for streaming tests.

## Viewer experience

The public viewer is served at `/`. Event title and description are read from
the `event_title` and `event_description` settings; an optional
`event_logo_path` is also read when it contains a valid generated logo filename.
If no settings exist, the page displays a generic "Live Stream" heading without
branding.

The player requests the same-origin fixed HLS route
`/hls/stream/index.m3u8`. Browsers with native HLS support use native playback;
other supported browsers load the bundled hls.js asset. The page does not
autoplay with sound and provides browser-native video controls.

The web document root is `public/`. Private application code, environment files,
SQLite databases, and logs are outside that directory. Uploaded event logos are
stored in the separate `streambase_uploads` runtime volume and selectively served
as canonical PNGs. Never copy real credentials or runtime data into this
repository.
