# Phase 05 — Authentication and Access Control

## Objective

Implement secure administrator authentication and optional shared viewer-password mode. Protect the actual HLS media resources, not just the viewer page.

## Scope

- Dedicated administrator login and logout.
- Secure PHP session handling.
- Administrator password hashing and verification.
- Public and password-protected viewer modes.
- Viewer password form and session-based unlock flow.
- HLS playlist and segment protection using Nginx authorization subrequests to PHP.
- CSRF protection for state-changing forms.
- Login rate limiting or throttling.
- Documented administrator bootstrap and recovery procedure.

## Credential boundaries

Keep administrator password, optional shared viewer password, and OBS publishing credential independent. Never reuse or disclose credentials across these boundaries.

## Session requirements

- HTTP-only cookies; Secure in HTTPS production.
- Appropriate SameSite policy.
- Regenerate session ID after successful authentication.
- Sensible idle and absolute session lifetimes.
- Invalidate sessions on logout.
- Never store plaintext passwords in sessions.
- Never put session IDs in URLs or logs.

## Viewer access

**Public mode:** viewer page and HLS resources are accessible without a viewer password. Admin routes remain protected.

**Protected mode:** viewer page shows a password form until authenticated. Successful password verification establishes a viewer session. Nginx must validate that session before serving every playlist and segment. Direct requests without a valid session are denied.

Changing the viewer password should invalidate existing viewer sessions. Document and test the exact policy.

## Nginx integration

Use a protected same-origin HLS location with Nginx auth_request or an equivalently secure documented mechanism. Forward the viewer session cookie to the PHP authorization subrequest.

Test master playlists, media playlists, every media segment, and any additional HLS resources. The authorization endpoint returns a status only; it must not redirect or return HTML. Fail closed if authorization is unavailable.

## Security requirements

- Use password_hash() and password_verify().
- Use CSRF tokens on state-changing forms.
- Rate-limit repeated failed login attempts.
- Use generic authentication failure messages.
- Prevent session fixation.
- Ensure viewer authentication never grants admin access.
- Escape output and validate inputs server-side.
- Never log passwords, hashes, session IDs, or publishing credentials.
- Never rely on client-side JavaScript or obscurity for access control.

## Acceptance criteria

- Admin routes require a valid admin session.
- Login and logout work correctly.
- Passwords are stored only as secure hashes.
- Public mode permits viewing without a password.
- Protected mode blocks the viewer page until the correct password is entered.
- Direct playlist and segment requests are denied without a valid viewer session.
- Valid viewer sessions can play the stream.
- Expired and revoked sessions are denied.
- Password changes invalidate viewer sessions according to policy.
- CSRF and rate limiting are tested.
- Nginx authorization fails closed.
- No secrets are exposed in responses or logs.

## Completion report

Include session policy, rate-limit strategy, Nginx authorization configuration, direct-HLS test results, and remaining security assumptions.
