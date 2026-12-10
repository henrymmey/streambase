# Phase 06 — Administration and Event Configuration

## Objective

Provide an authenticated admin interface for configuring event presentation and viewer access without editing source code or restarting the application.

## Scope

- Admin dashboard protected by Phase 05 authentication.
- Edit event title and description.
- Upload, replace, and remove event logo.
- Select public or password-protected viewer access.
- Set or change shared viewer password.
- Display stream status using a server-side MediaMTX status integration.
- Display OBS connection instructions and publishing endpoint only to authenticated administrators.
- Provide validation and success/error feedback.

## Configuration

Persist event-specific settings in the settings repository/service. Suggested keys:
- event_title
- event_description
- event_logo_path
- viewer_access_mode (public or password)
- viewer_password_hash

Do not hard-code the first event's name, school, venue, logo, or description in application logic.

## Logo upload security

- Accept only explicitly supported image formats.
- Inspect MIME type server-side; do not trust extension or browser-provided content type.
- Enforce a conservative file-size limit.
- Validate dimensions and reject malformed images.
- Generate random server-side filenames.
- Prevent script execution in upload storage.
- Store uploads outside the public document root where practical, or serve through a safe image route.
- Remove superseded files safely after the new setting is persisted.
- Never trust user-supplied paths.
- Avoid inline SVG or other active content unless a reviewed sanitization strategy exists.

## Stream status

Query MediaMTX through a server-side service. Keep API access private. If status cannot be determined, show unknown rather than incorrectly reporting online or offline. Public viewer playback must not depend on the admin status endpoint.

## Security and usability

- Require admin authentication for every admin route and mutation.
- Apply CSRF protection to all state-changing requests.
- Validate and normalize settings server-side.
- Escape user-controlled text in templates.
- Do not expose publishing credentials on public pages or in logs.
- Make destructive actions explicit.

## Acceptance criteria

- Admin can update title and description and see changes on viewer page.
- Admin can upload and replace a valid logo.
- Invalid, oversized, or disallowed uploads are rejected.
- Public and protected modes can be switched in the admin UI.
- Viewer password is stored as a hash, never plaintext.
- Existing sessions follow Phase 05 invalidation policy.
- OBS connection instructions are admin-only.
- Stream status is accurate or unknown when unavailable.
- All admin mutations require authentication and CSRF validation.
- No event-specific hard-coding is introduced.

## Completion report

List settings, upload validation, admin routes, status behavior, security checks, and tests.
