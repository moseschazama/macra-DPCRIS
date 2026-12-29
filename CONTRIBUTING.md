# Contributing to DPCRIS

Thank you for contributing to DPCRIS. This guide keeps the codebase consistent and the history clean.

## Getting started

1. Install dependencies and prepare the environment as described in [`README.md`](README.md).
2. Create a feature branch from `main`: `git switch -c feat/<short-description>` or `fix/<short-description>`.
3. Make your change, add or update tests, and run `php artisan test --compact` and `vendor\bin\pint --dirty`.
4. Open a pull request against `main` with a short description of the change and how it was verified.

## Commit guidelines

- Use scoped, imperative messages: `feat(parcels): add event projection service`, `fix(alerts): dedupe stale alerts`, `docs: update API examples`.
- Keep each commit focused on one logical change.
- Commit authorship must reflect the person who wrote the change. Use your own name and email configured in Git.
- Do not commit generated build output, local databases, `.env` files or vendor dependencies.

## Code standards

- PHP follows Laravel conventions and Laravel Pint formatting (`vendor\bin\pint --dirty`).
- Use typed parameters and return types, curly braces, and TitleCase enum keys.
- Business logic lives in `app/Services`; controllers stay thin.
- Every schema change is a new migration.
- New API endpoints are versioned under `/api/v1` and documented in `docs/05_API_SPECIFICATION.md` and the OpenAPI document.
- Tests use PHPUnit; add feature tests for new endpoints and unit tests for domain services.

## Data and security rules

- Never commit secrets, credentials or real personal data. Use synthetic fixtures labelled `MOCK`.
- Acknowledge the security baseline in `docs/06_SECURITY_PLAN.md`: RBAC on every endpoint, tenant isolation, consent-gated notifications, audit logging, validation of uploads, sensitive data encrypted at rest.
- Follow responsible disclosure for security issues; report privately to the project lead.

## Documentation and contributor listing

- Update the relevant document in `docs/` when behaviour, schema, API or regulatory assumptions change.
- When you join the team, add your name to the **Authors and contributors** section of `README.md` and record your workstreams in `docs/08_TEAM_RESPONSIBILITY_MATRIX.md`.
- Keep documents factual: mark assumptions and unverified items clearly instead of inventing values.

## Review checklist

- [ ] Tests pass locally and in CI (SQLite and PostgreSQL jobs)
- [ ] Pint passes
- [ ] Tenant isolation and permissions considered
- [ ] Personal data handling, consent and audit logging considered
- [ ] Documentation updated
- [ ] Demo data labelled `MOCK` where applicable
