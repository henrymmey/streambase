# Phase 07 — Reliability, Deployment, and Release

## Objective

Prepare Streambase for a real live event on a VPS. Verify deployment, security boundaries, restart behavior, monitoring, and capacity assumptions.

Starting the application successfully is not sufficient. The complete OBS-to-viewer path must be tested under realistic conditions.

## Scope

- Document and automate the chosen production deployment path.
- Configure Nginx, PHP-FPM, MediaMTX, HTTPS, and firewall rules.
- Ensure services start automatically and restart according to documented policy.
- Add health checks and useful operational logs.
- Add pre-event verification and troubleshooting guides.
- Test concurrent viewers and measure actual network egress.
- Document backup/restore for settings and uploaded branding.
- Document credential rotation and administrator recovery.
- Verify that public repository contents contain no secrets.

## Deployment requirements

- HTTPS in production; redirect HTTP to HTTPS.
- Expose only required public ports.
- Keep PHP-FPM, SQLite, application storage, MediaMTX API, and internal HLS origin private.
- Restrict RTMP publishing exposure where practical.
- Configure firewall rules explicitly.
- Run services with least privilege and restrictive filesystem permissions.
- Keep secrets in server-side configuration outside version control.
- Pin and document service versions and define an update procedure.
- Configure log rotation and disk-space monitoring.
- Ensure services restart after reboot and recover from process failure.

## Reliability and observability

Provide enough visibility to determine:
- Whether the website responds.
- Whether MediaMTX is running.
- Whether OBS is publishing.
- Whether HLS output is being generated.
- Whether an authorized viewer can retrieve playlists and segments.
- Whether disk, CPU, memory, bandwidth, or traffic limits are approaching.

Avoid unnecessary personal viewer data collection.

## Capacity planning

Estimate outbound traffic as viewer count multiplied by delivered bitrate, plus protocol overhead and bitrate variation. Verify sustained VPS throughput and monthly traffic policy.

Run a representative concurrent-viewer test. Record viewer count, delivered bitrate, CPU/memory, network throughput, and observed playback failures. Document tested limits rather than promising unsupported capacity.

## Pre-event checklist

- Confirm venue sustained upload capacity.
- Confirm OBS encoder, resolution, frame rate, bitrate, and keyframe interval.
- Verify RTMP endpoint and publishing credential.
- Test from the actual venue network.
- Test the configured viewer access mode.
- Test direct HLS playlist and segment access with and without a viewer session.
- Test current desktop and mobile browsers.
- Test multiple concurrent viewers.
- Confirm VPS egress and traffic limits.
- Confirm HTTPS certificate validity.
- Verify restart and recovery behavior.
- Prepare a fallback communication plan for internet or stream failure.

## Acceptance criteria

- Production deployment can be completed using documentation.
- HTTPS works and HTTP redirects.
- Only intended ports are publicly reachable.
- Private services and files are inaccessible from the public internet.
- Services start after reboot and recover from failure.
- Health checks accurately report service availability.
- Logs contain no secrets.
- Backup and restore are documented and tested.
- A realistic concurrent-viewer test is completed and its limits documented.
- Full OBS-to-browser workflow passes in the target environment.
- A pre-event operator checklist is available.

## Release gate

Do not call Streambase production-ready until acceptance criteria have been verified on the intended VPS and network path. Document known limitations and tested capacity.

## Completion report

Provide deployment commands, service versions, firewall exposure, TLS configuration, monitoring and recovery behavior, backup/restore results, load-test results, and a release-readiness assessment.
