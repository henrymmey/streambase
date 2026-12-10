# Phase 02 — Project Foundation

## Objective

Create the minimal, maintainable PHP application foundation. Do not attempt to build the complete product in this phase.

## Scope

- Establish PHP runtime requirements and Composer configuration.
- Add PSR-4 autoloading and a clear application structure.
- Add environment-based configuration with validation and safe defaults.
- Add a minimal HTTP entry point and routing mechanism.
- Add PDO SQLite connection management and repeatable schema initialization.
- Add a health endpoint that reports availability without disclosing secrets or infrastructure details.
- Add error handling, server-side logging, and a basic automated test setup.
- Document local development setup and provide an example environment file with placeholders only.

## Suggested structure

Adapt to existing repository conventions while preserving separation between public and private files:

- app/Controllers
- app/Services
- app/Repositories
- app/Middleware
- app/Support
- app/Views
- bootstrap
- config
- database/migrations
- public/index.php and public/assets
- routes
- storage/logs and storage/uploads
- tests
- deploy
- .env.example
- .gitignore
- composer.json

The web document root must be public/. Never expose .env, SQLite files, logs, private source code, or uploaded originals.

## Requirements

- Use strict types where practical and PSR-12 style.
- Use prepared statements for SQL.
- Do not commit .env, credentials, local databases, logs, or user uploads.
- Create runtime directories with restrictive permissions.
- Validate required environment variables at startup.
- Keep exception details out of public responses.
- Keep dependencies minimal and maintained.

## Acceptance criteria

- A clean checkout can be installed using documented commands.
- Composer autoloading works.
- The application starts using the documented local setup.
- The health endpoint responds successfully when the application is healthy.
- SQLite can be initialized repeatably.
- Invalid configuration fails safely without exposing secrets.
- No credentials or runtime data are committed.
- Automated tests pass.

## Out of scope

MediaMTX integration, OBS publishing, HLS playback, admin UI, viewer authentication, and production deployment automation.

## Completion report

Report files created, setup commands, tests and results, and deviations from the architecture.
