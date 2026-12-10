# Phase 03 — Streaming Pipeline

## Objective

Establish a working single-channel media pipeline from OBS Studio to MediaMTX and expose HLS output for browser playback.

## Scope

- Add a documented MediaMTX configuration for one fixed Streambase stream path.
- Configure RTMP publishing from OBS.
- Configure publisher authentication with a dedicated secret.
- Enable HLS output for the one path.
- Keep MediaMTX API, metrics, and management interfaces private.
- Provide a private or development-only health/status check.
- Document OBS server URL, stream-key format, encoder recommendations, and test procedure.
- Provide a reproducible local or staging setup using the deployment approach selected in Phase 01.

## Constraints

- Exactly one configured stream path. Do not add arbitrary paths or multi-stream database models.
- Never expose the publish credential to viewer-facing routes.
- Do not expose MediaMTX management APIs publicly.
- Do not transcode unless a documented compatibility issue requires it.
- Prefer H.264 video and AAC audio for browser compatibility.
- HLS output must be reachable by Nginx for same-origin proxying.

## OBS baseline

Document practical starting settings:
- Video: H.264.
- Audio: AAC.
- Resolution/frame rate: start with 1080p at 30 fps only if broadcaster hardware and venue upload capacity support it.
- Keyframe interval: 2 seconds.
- Video bitrate: select based on upload capacity and expected audience egress.
- Audio bitrate: approximately 128–160 kbit/s.

These are recommendations, not guaranteed optimal values. Test the actual venue network and VPS capacity.

## Acceptance criteria

- OBS can publish using the dedicated credential.
- Incorrect or missing publisher credentials are rejected.
- MediaMTX reports an active stream while OBS is publishing.
- HLS playlists and segments are generated and retrievable through the private/staging route.
- Playback works in a test browser player.
- Stopping OBS transitions the stream to offline within a documented interval.
- MediaMTX recovers using the documented restart procedure.
- No publishing secret appears in public assets, logs, or committed configuration.
- Manual verification and automated tests are documented.

## Operational notes

HLS latency is acceptable for the initial use case. Do not add Low-Latency HLS without a measured requirement.

Estimate egress as viewer count multiplied by delivered bitrate, plus overhead. Verify VPS throughput and monthly traffic limits.

## Out of scope

Final viewer design, viewer password flow, admin settings UI, recording, and video-on-demand.

## Completion report

Report MediaMTX version, configuration approach, RTMP and HLS endpoint shapes, firewall requirements, test results, and known latency/compatibility limitations. Never include actual credentials.
