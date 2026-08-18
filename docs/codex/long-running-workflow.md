# HelpBridge long-running workflow

Use this workflow for changes that span the Laravel API, web frontend, mobile
client, deployment configuration, or more than one work session.

## 1. Research

- Restate the requested outcome in the active run note.
- Read the closest `AGENTS.md`, relevant README sections, current diffs, and
  the implementation being changed.
- Record facts separately from assumptions.
- Do not change production code during this phase.

Exit when the affected boundaries, constraints, and verification commands are
known.

## 2. Implementation

- Work from the recorded findings and keep the smallest coherent diff.
- Preserve unrelated and pre-existing changes.
- Update the run note whenever an assumption changes.
- Run `sh scripts/check.sh fast` after each coherent batch.

Exit when the requested behavior exists and the fast checks pass.

## 3. Verification

- Review the complete diff for secrets, generated files, debug code, and
  accidental changes.
- Run `sh scripts/check.sh full`.
- When deployment files changed, also run `sh scripts/check.sh railway`.
- If Docker or its registry is unavailable, record the backend or
  production-image check as blocked; do not report it as passing.
- Record exact commands and results in the run note.

Exit when all available checks pass and every unavailable check has an explicit
reason and follow-up.

## Stop and approval conditions

Stop for user approval before:

- `railway up`, a Railway dashboard deploy, or changing production variables;
- `eas build`, `eas submit`, App Store Connect, or Google Play publication;
- pushing, force-updating, or deleting remote Git refs;
- destructive database or filesystem commands;
- adding a materially different service or paid dependency.

## Resume procedure

1. Read the active run note.
2. Confirm the working tree still matches its Current State.
3. Re-run the last completed verification command if relevant.
4. Continue from Next Step; do not repeat completed work without evidence that
   it is stale.
