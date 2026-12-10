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

In local or testing mode, `http://localhost:8080/health/stream` reports whether
the fixed `live/stream` MediaMTX path is active. This route is disabled outside
local and testing environments.

For direct PHP development on a host with PDO SQLite enabled:

```bash
composer install
cp .env.example .env
# Replace APP_KEY and set local absolute paths in .env.
composer migrate
php -S 127.0.0.1:8080 -t public
```

## Viewer experience

The public viewer is served at `/`. Event title and description are read from
the `event_title` and `event_description` settings; an optional
`event_logo_path` is also read when it points to a safe `/uploads/...` path.
If no settings exist, the page displays a generic "Live Stream" heading without
branding.

The player requests the same-origin fixed HLS route
`/hls/stream/index.m3u8`. Browsers with native HLS support use native playback;
other supported browsers load the bundled hls.js asset. The page does not
autoplay with sound and provides browser-native video controls.

The web document root is `public/`. Private application code, environment files,
SQLite databases, logs, and uploads are outside that directory. Never copy real
credentials or runtime data into this repository.
