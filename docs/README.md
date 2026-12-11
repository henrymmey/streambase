# Streambase Documentation

Streambase is a self-hosted, single-channel live-streaming platform. It receives a broadcast from OBS Studio, delivers it to viewers in a browser, and provides a small administration interface for event branding and access settings.

The first deployment may be a school concert, but the product is generic: event names, logos, descriptions, and access settings are configuration, never source-code constants.

## Implementation roadmap

| Phase | Specification | Outcome |
|---|---|---|
| 00 | [Product scope and requirements](phases/00-product-scope-and-requirements.md) | Complete — product boundaries and acceptance criteria |
| 01 | [Architecture and technical decisions](phases/01-architecture-and-technical-decisions.md) | Complete — component responsibilities and system interfaces |
| 02 | [Project foundation](phases/02-project-foundation.md) | Complete — PHP application skeleton and local development setup |
| 03 | [Streaming pipeline](phases/03-streaming-pipeline.md) | Complete — OBS publishing, MediaMTX ingest, and HLS output |
| 04 | [Viewer experience](phases/04-viewer-experience.md) | Responsive viewer page and browser playback |
| 05 | [Authentication and access control](phases/05-authentication-and-access-control.md) | Complete — separate admin/viewer authentication and protected HLS |
| 06 | [Administration and event configuration](phases/06-administration-and-event-configuration.md) | Implemented — automated checks pass; live container integration remains unverified |
| 07 | [Reliability, deployment, and release](phases/07-reliability-deployment-and-release.md) | Production deployment and operational readiness |

Implement phases in order. A phase is complete only when its acceptance criteria are verified and its tests pass.

## AI-assisted development

Use [the reusable AI implementation prompt](AI_IMPLEMENTATION_PROMPT.md) with the relevant phase specification. Replace the phase number and title, then provide the prompt and phase document to the coding agent.

Agents must inspect the current repository before editing, preserve existing work, follow the architecture, avoid unrelated refactors, and report test results honestly.

## Binding product constraints

- Exactly one live stream. Do not introduce multi-stream abstractions.
- OBS Studio publishes using RTMP.
- MediaMTX handles media ingest and HLS packaging.
- Nginx serves the website and same-origin HLS route.
- PHP handles application logic, sessions, administration, and settings.
- Viewer access is either public or protected by one shared password.
- Administrator, viewer, and OBS publishing credentials are separate.
- PHP must never proxy or buffer video payloads.
- Secrets and runtime data must never be committed to this public repository.
- Keep the system small enough to operate on a modest self-managed VPS.

## Status

These documents define the intended product and implementation plan. They do not imply that the described features have already been implemented.
