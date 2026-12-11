# Streaming Pipeline Operations

## Components and endpoints

MediaMTX is pinned to `bluenviron/mediamtx:1.15.6`. Docker Compose exposes RTMP
on host port `1935`. HLS and the MediaMTX API remain private to the Compose
network:

- RTMP input: `rtmp://<host>/live/stream`
- HLS origin: `http://mediamtx:8888/live/stream/`
- Same-origin viewer route: `/hls/stream/`
- MediaMTX API: `http://mediamtx:9997` (no host port)

The fixed RTMP application is `live` and the fixed stream key is `stream`.
Only MediaMTX reads and writes media data. Nginx proxies HLS resources directly
to MediaMTX and PHP does not proxy or buffer video payloads.

## Publishing credentials

Set these values in the deployment `.env`; never commit them:

```dotenv
MTX_PUBLISH_USERNAME=streambase
MTX_PUBLISH_PASSWORD=<a-unique-random-secret-at-least-32-characters>
```

MediaMTX authentication is username/password authentication with publishing
permission only for `live/stream`. HLS reads are served through the same-origin
Nginx route and authorization is enforced for every playlist and segment.
Keep the MediaMTX API, metrics, RTMP management, database, logs, and private
storage off the public internet.

Configure OBS with:

- Server: `rtmp://<host>/live`
- Stream Key: `stream`
- Authentication: use the publishing username and password supported by your
  OBS build or RTMP URL format. Do not place the password in public pages,
  browser assets, source control, or server banners.

If the OBS installation does not expose RTMP credentials in its normal fields,
embed them only in the private OBS configuration using the credentials syntax
supported by that OBS build. Verify against a local test before production.

## OBS baseline

- Video codec: H.264
- Audio codec: AAC
- Resolution: start at 1080p 30 fps only if hardware and venue upload permit
- Keyframe interval: 2 seconds
- Video bitrate: test and select for venue upload capacity
- Audio bitrate: 128–160 kbit/s

Do not enable adaptive transcoding or low-latency HLS unless a measured
compatibility need requires a later change.

## Local setup

```powershell
Copy-Item .env.example .env
# Replace APP_KEY and MTX_PUBLISH_PASSWORD with unique random values.
docker compose up --build
```

Check application health at `http://localhost:8080/health`. In local/testing
mode, check `http://localhost:8080/health/stream`.
The stream health route returns `active`, `offline`, or `unknown` (`503` when
offline or unknown); an unavailable MediaMTX API is not reported as offline.

Configure event branding and viewer access at `/admin` after administrator
login. The dashboard reports MediaMTX status as active, offline, or unknown;
unknown indicates the private API was unavailable or returned an invalid
response. It also shows the OBS server URL and fixed stream key, but never the
publishing password.

Start OBS, then verify:

1. OBS reports a successful connection.
2. `/health/stream` returns `{"status":"active"}` within a few seconds.
3. The MediaMTX API on the private network can list `live/stream` as ready.
4. `http://localhost:8080/hls/stream/index.m3u8` returns a playlist.
5. Every segment named by the playlist is reachable through
   `http://localhost:8080/hls/stream/`.
6. Play the HLS URL in a browser supporting HLS or hls.js.

## Failure and recovery tests

- Missing or incorrect publisher credentials must be rejected by OBS/MediaMTX.
- Stopping OBS removes active stream readiness; expect the stream status to
  transition to offline within 5–10 seconds.
- Restart the stack with `docker compose restart mediamtx`, then repeat the
  OBS publish and HLS checks. Use `docker compose logs mediamtx` for local
  diagnostics; do not paste publishing secrets into tickets or issue reports.
- If the HLS route does not respond, verify that MediaMTX is ready and its
  private port `8888` is reachable from Nginx.

## Firewall and deployment

Primary public exposure is Nginx port `8080` locally or `80/443` in a later
production proxy deployment. Port `1935` must be reachable from the broadcaster
and may be restricted to its source IP where practical.

Do not publish host ports for MediaMTX port `8888` or `9997`. Restrict VPS
firewall access so they are reachable only through Compose/Nginx private
networking. RTMP is not encrypted; consider RTMPS later only with a verified
MediaMTX deployment configuration.
