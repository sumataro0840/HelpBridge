# AGENTS.md

## Project overview

HelpBridge is a Laravel-based matching service that connects foreign residents or visitors in Japan with local helpers.

The project is currently an MVP.

## Technology

- Ubuntu
- Docker Compose
- Laravel
- PHP
- PostgreSQL
- Blade
- Tailwind CSS
- Laravel Breeze

Run PHP, Composer, Artisan, database, and test commands inside the Docker containers unless the existing project documentation explicitly says otherwise.

## Current architecture

Preserve the existing project structure and conventions.

Use the existing layers where applicable:

- Controllers
- Services
- Repositories
- Form Requests
- Policies
- Eloquent Models
- Factories
- Feature Tests

Do not remove or bypass existing layers without a clear technical reason.

Avoid fat controllers.

## Current implementation priorities

The current priorities are:

1. Localization
2. Public user profiles
3. User activity statistics
4. Supported-language management
5. Profile editing
6. Automated tests

Payment functionality is out of scope.

AI translation is out of scope.

Real-time chat is out of scope.

Do not remove or modify the existing Tweet or TweetLike functionality unless explicitly requested. It is intentionally retained.

## Localization

Support these locales:

- ja: Japanese
- en: English
- zh_CN: Simplified Chinese
- vi: Vietnamese
- ko: Korean

Use Laravel's standard localization functionality.

Store the user's preferred locale when appropriate.

All new user-facing fixed text must use translation keys.

Do not automatically translate user-generated content.

## Frontend policy

The current Blade frontend is temporary.

A separate frontend may be introduced later.

Therefore:

- Keep Blade views simple and functional.
- Do not spend significant effort on visual styling.
- Do not introduce a large UI library unless explicitly requested.
- Keep business logic out of Blade templates.
- Structure backend functionality so that an API layer can be added later.
- Do not tightly couple domain logic to Blade or browser sessions.

Basic responsive Tailwind styling is sufficient.

## Profiles and activity statistics

Public profile pages may display:

- Name
- Profile image
- Biography
- Supported languages
- Registration date
- Completed support count
- Review count
- Average rating
- Public social links

Use existing relational data to calculate statistics where reasonable.

Avoid storing duplicated aggregate values unless performance requirements justify it.

Prevent N+1 queries.

## Database rules

Use migrations for all schema changes.

Do not edit old migrations that may already have been executed unless explicitly requested.

Use foreign keys and indexes where appropriate.

Preserve data compatibility.

Use enums or constants consistently with the existing project.

## Security

Use:

- Policies for authorization
- Form Requests for validation
- Escaped Blade output
- Safe file upload validation
- URL validation for social links
- Appropriate mass-assignment protection

Never expose secrets from `.env`.

Public profiles must not expose email addresses or other private fields.

## Testing

Add or update Feature Tests for new behavior.

At minimum, test:

- Authorization
- Validation
- Locale switching
- Public profile visibility
- Profile editing
- Activity-statistic calculations

Do not delete existing tests to make the suite pass.

## Scope control

Make the smallest change that fully satisfies the task.

Do not perform unrelated refactoring.

Do not rename public routes, database columns, classes, or existing behavior unless required.

Before changing architecture, inspect the current implementation and preserve its conventions.

## Completion report

At the end of each task, report:

- Changed files
- Implemented behavior
- Database migrations
- Tests executed
- Test results
- Remaining risks or follow-up items

## Long-running Codex workflow

For work expected to span multiple phases or sessions, read
`docs/codex/long-running-workflow.md` before changing code.

- Keep one active run note under `docs/agent-runs/`.
- Separate Research, Implementation, and Verification in the run note.
- Update Current State and Next Step before a handoff or interruption.
- Use `sh scripts/check.sh fast` during iteration and
  `sh scripts/check.sh full` before reporting completion.
- Do not treat skipped checks as passing checks.
- External deploys, app-store submissions, destructive Git operations, and
  dependency upgrades outside the task scope require explicit user approval.

## Long-running Codex workflow

For work expected to span multiple phases or sessions, read
`docs/codex/long-running-workflow.md` before changing code.

- Keep one active run note under `docs/agent-runs/`.
- Separate Research, Implementation, and Verification in the run note.
- Update Current State and Next Step before a handoff or interruption.
- Use `sh scripts/check.sh fast` during iteration and
  `sh scripts/check.sh full` before reporting completion.
- Do not treat skipped checks as passing checks.
- External deploys, app-store submissions, destructive Git operations, and
  dependency upgrades outside the task scope require explicit user approval.
