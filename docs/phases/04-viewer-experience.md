# Phase 04 — Viewer Experience

## Objective

Build the public-facing viewer page and integrate browser playback with the HLS output from Phase 03. The page must be generic and driven by stored settings.

## Scope

- Implement the server-rendered viewer page.
- Display configured event title, description, and logo.
- Integrate hls.js where native HLS is unavailable.
- Use native HLS playback where supported.
- Add loading, live, offline, and playback-error states.
- Make the layout responsive and accessible.
- Use a same-origin HLS URL routed through Nginx.

## Playback behavior

- Detect native HLS support before initializing hls.js.
- Clean up the hls.js instance when the player is disposed.
- Handle manifest and fatal playback errors without an infinite retry loop.
- Display an understandable offline or retry state when no stream is available.
- Do not expose RTMP URLs, publishing credentials, MediaMTX API details, or private network addresses.
- Do not autoplay with sound. Respect browser autoplay restrictions and provide obvious controls.

## Design requirements

- Event title is the primary heading.
- Video player is the main content.
- Logo and description are optional.
- Support narrow mobile screens and desktop.
- Use semantic HTML, keyboard-accessible controls, visible focus states, and sufficient contrast.
- The page must not depend on a particular school, venue, or event.

## Acceptance criteria

- The page renders configured event settings.
- Missing optional branding does not break the layout.
- HLS playback works in a supported desktop browser.
- Native HLS is used where appropriate.
- Offline and fatal playback states are understandable.
- Errors do not cause uncontrolled retry loops.
- Layout works on mobile viewports.
- No private credentials or internal endpoints appear in the browser.
- Automated tests and manual browser checks pass.

## Out of scope

Admin settings forms, viewer password authentication, chat, viewer accounts, and multi-stream navigation.

## Completion report

List routes, templates, assets, player behavior, browsers tested, and known playback limitations.
