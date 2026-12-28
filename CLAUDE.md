# Projectile

Projectile replaces Linear in James's AI-driven development workflow. Planning
happens in Claude chat, Claude Code builds from issues, and Projectile holds
everything that passes between them.

## The plan

- `docs/plan.md` is the plan and the source of truth. Never edit it unless
  James says so.
- Use the plan's terms exactly: Project, Epic, Issue, Run order, Run,
  Follow-up, Integration, Domain, Document. Never "team".

## Code

- Use the `laravel-best-practices` and `testing-best-practices` skills for all
  application code and tests.
- PHP 8.5. American English in code, copy and docs.
- Data belongs to an account. `account_id` is the key, not `user_id`.
- URLs and tools use a project's prefix and an issue's identifier, such as
  `CB-24`, and also accept the public ID of either. Anything else that appears
  in one uses a public ID from the Auth package (`HasPublicId`).
- Date and time columns end in `_at`.
- Every page follows `docs/design/design.md`. Use its color tokens, never raw colors.
- Production has real data. Add a new migration for every schema change, and
  never edit a migration that has already run.

## Before finishing any task

The full test suite, Pint and PHPStan all pass. `composer test` runs all three.
