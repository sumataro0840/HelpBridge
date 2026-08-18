# Agent Run: React Native and Railway delivery path

Status: completed

## Goal

Provide a TypeScript React Native client that can be built for iOS and Android,
connect it to the Laravel API, keep Railway deployment reproducible, and add a
safe research/implementation/verification loop for future Codex work.

## Scope

- In scope: Expo SDK 57 mobile client, API token persistence, multi-device API
  authentication, EAS profiles, Railway backend checks, repository-local Codex
  workflow and verification script.
- Out of scope: payment, AI translation, real-time chat, store submission,
  production deployment, and removal of Blade, SwiftUI, Tweet, or TweetLike.

## Research

### Relevant files

- `AGENTS.md`
- `resources/js/spa/`
- `routes/api.php`
- `app/Http/Controllers/Api/`
- `Dockerfile`, `railway.toml`, `railway/`
- `ios/HelpBridgeiOS/`

### Findings and assumptions

- The Laravel JSON API and React SPA already cover the primary matching flow.
- The former `remember_token` API authentication allowed only one active client
  per user, so mobile and web sessions would invalidate each other.
- Railway already uses a production Dockerfile, pre-deploy migration, `/up`
  healthcheck, and PostgreSQL variables.
- The existing SwiftUI client stays in place during the migration.
- Expo SDK 57 targets React Native 0.86 and Node 22.13 or newer.

## Implementation plan

1. Add the Expo TypeScript app and secure token storage.
2. Implement the primary request workflow against the existing API.
3. Add independent device tokens without breaking legacy bearer tokens.
4. Add EAS, Railway, and repeatable verification instructions.
5. Run fast/full checks and record exact outcomes.

## Changes

- Expo SDK 57 project created under `mobile/`.
- Mobile API client, authentication state, localization, and primary request
  screens added.
- Multi-device hashed API token model, service, migration, and tests added.
- Long-running workflow files and command policy added.

## Verification

- Format: `docker compose exec -T app vendor/bin/pint --dirty` passed;
  `git diff --check` passed.
- Typecheck: root Vite/React and `mobile/` TypeScript checks passed. Expo SDK
  dependency validation reported compatible versions.
- Tests: Laravel suite passed: 57 tests, 300 assertions.
- Build: Vite production build passed. Expo/Metro exported Android and iOS
  bundles successfully (603 and 605 modules respectively).
- Deployment smoke check: Railway pre-deploy migration, config cache, route
  cache, and view cache passed. Local HTTP checks returned `/up` 200, `/app`
  200, `/api/login` 200, and protected API without a token 401.
- Production image: two local `docker build` attempts stopped before executing
  the Dockerfile because Docker Hub metadata requests timed out for the base
  images. Retry `sh scripts/check.sh railway` when registry access is available.
- Toolchain: Node 24.19 and Xcode 26.6 are available. Android SDK/`adb` is not
  installed locally, so Android native binaries use EAS cloud builds.
- Dependency audit: the Laravel/Vite tree reported no npm vulnerabilities. The
  Expo SDK 57 tree currently reports 7 moderate and 11 high transitive npm
  advisories in Expo/Metro/React Native build tooling; npm only proposes
  incompatible SDK downgrades, so no force-fix was applied.

## Current state

- Source, configuration, migration, tests, mobile bundles, and local services
  are ready. External Railway deployment and signed EAS builds were not started
  because they require the user's accounts, production URL, credentials, and
  explicit approval.

## Next step

- Set Railway variables and deploy the backend, then set the resulting HTTPS
  API URL in EAS preview/production environments.
- Run an EAS preview build on both platforms and verify login/request flows on
  physical devices before creating store builds.
- Retry the production Docker image check when Docker Hub is reachable and
  monitor Expo SDK 57 advisory updates without applying an SDK downgrade.
