# Documentation Index

This is the entry point for the Electronics Store project documentation. The README contains installation and deployment requirements; the architecture and validation guides describe the implementation and how to verify changes.

## Core documentation

| Document | Purpose |
| --- | --- |
| [README.md](README.md) | Prerequisites, local setup, Docker, passkeys, identifiers, uploads, testing, and deployment notes |
| [AGENTS.md](AGENTS.md) | Repository-specific guidance for contributors and AI assistants |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Branches, pull requests, translations, tests, and code-quality expectations |
| [docs/architecture.md](docs/architecture.md) | Current routes, catalog, administration, cart, data model, authentication, locale, and security behavior |
| [docs/project-structure.md](docs/project-structure.md) | Detailed internal organization of directories, request flows, domains, views, tests, and change conventions |
| [docs/validation.md](docs/validation.md) | Focused tests, dependency updates, Docker checks, audits, migrations, and test selection |
| [docs/ci.md](docs/ci.md) | GitHub Actions workflows, Docker image targets, and audit behavior |
| [docs/formatting.md](docs/formatting.md) | Pint and Prettier configuration and troubleshooting |
| [docs/static-analysis.md](docs/static-analysis.md) | PHPStan, Larastan, Semgrep, CodeQL, and security-analysis workflows |
| [SECURITY.md](SECURITY.md) | Vulnerability-reporting policy |

## Repository map

| Path | Responsibility |
| --- | --- |
| `routes/web.php` | Catalog, cart, language, store, product, section, and administration routes |
| `routes/settings.php` | Livewire account settings routes |
| `app/Http/Controllers/` | HTTP controllers for the catalog, cart, stores, products, sections, and orders |
| `app/Http/Middleware/` | Locale and administrator middleware and security headers |
| `app/Models/` | Eloquent models and UUIDv7 application relationships |
| `app/Actions/Fortify/`, `app/Concerns/`, `app/Providers/` | Authentication actions, shared validation, and Fortify/passkey configuration |
| `resources/views/` | Blade storefront, administration pages, layouts, and Livewire page components |
| `resources/css/`, `resources/js/`, `vite.config.js` | Tailwind CSS, Vite Plus, and passkey frontend integration |
| `lang/` | Interface translations for Catalan, Spanish, and English |
| `database/migrations/`, `database/seeders/` | Schema, indexes, UUID migrations, and demonstration data |
| `tests/Feature/` | Pest feature tests, including administration, cart, auth, settings, locale, and migrations |
| `tests/Security/` | Static security-analysis tests |
| `tests/Fixtures/Security/` | Intentionally vulnerable code used only by the security tests; excluded from the production image |
| `.github/workflows/` | Lint, test, security, CodeQL, and optional browser CI |
| `docs/` | Architecture, validation, CI, formatting, and static-analysis guides |

## Quick start

Read [README.md](README.md) before setup. It documents Docker persistence, MySQL upgrades, application identifiers, passkeys, and image uploads.

```powershell
# Local setup (PHP and Node.js required)
composer setup

# Start the Laravel, queue, and Vite development processes
composer dev

# Docker application
docker compose up --build -d

# Docker test suite
docker compose --profile test run --build --rm test
```

Do not run `composer setup`, migrations, seeders, or rollback operations against shared or production data without first understanding their consequences.

## Key technologies

| Component | Technology |
| --- | --- |
| Backend | Laravel 13 |
| Frontend | Livewire 4 and Flux UI |
| Styling | Tailwind CSS 4 |
| Authentication | Fortify 1.45+, passkeys 0.3.1+, optional two-factor authentication |
| Frontend tooling | Vite Plus 1.12, pnpm 12.31.0 |
| PHP | 8.5+ with GD support |
| Node.js | 22.18.0, 24.11.0, or 26+ |
| Database | MySQL 26.10 in Docker; SQLite in the default test environment |

The exact constraints and supported ranges are defined in [composer.json](composer.json) and [package.json](package.json).

## Development and validation

```powershell
# Test a focused feature file
php artisan test tests/Feature/StoreEndpointsTest.php

# PHP formatting check
composer test:lint

# PHP and frontend formatting checks
composer test:format

# Static security tests
./vendor/bin/pest tests/Security/StaticAnalysisTest.php

# Clear configuration and run the complete Composer test suite
composer test

# Build frontend assets
pnpm run build
```

Use [docs/validation.md](docs/validation.md) to select the right test file and to run disposable MySQL migration tests. The CI guide is [docs/ci.md](docs/ci.md).

## Security and implementation notes

- Administrative routes require the `admin` middleware; administrators are identified with `EnsureUserIsAdmin`.
- Cart operations verify order ownership and open-order state.
- Input, associated records, quantities, and product/store references are validated.
- Application entities and pivots use UUIDv7 identifiers; framework-owned internal tables retain their Laravel formats.
- Passkeys require HTTPS or `localhost`, and `APP_KEY` must remain stable.
- Product uploads accept JPEG, PNG, GIF, and WebP up to 2 MiB and 4096 x 4096 pixels.
- Original uploaded files are retained and are not re-encoded or sanitized.
- Docker Compose persists MySQL data but does not persist `storage/app/public` uploads.
- The current cart and order flow does not implement payment, inventory reservation, or stock deduction.

Keep credentials, `.env`, and uploaded sensitive files out of source control. Review [SECURITY.md](SECURITY.md) for vulnerability reporting and [CONTRIBUTING.md](CONTRIBUTING.md) before submitting changes.

## Security and formatting reports

- [SECURITY_FIX_REPORT.md](SECURITY_FIX_REPORT.md) describes previously identified security fixes and their validation.
- [SECURITY_TESTS_MAPPING.md](SECURITY_TESTS_MAPPING.md) maps static tests to vulnerability categories.
- [VULNERABLE_EXAMPLES_TEST_RESULTS.md](VULNERABLE_EXAMPLES_TEST_RESULTS.md) documents vulnerable-example test behavior.
- [tests/Security/StaticAnalysisTest.php](tests/Security/StaticAnalysisTest.php) contains the static checks.
- [tests/Feature/FormattingTest.php](tests/Feature/FormattingTest.php) contains formatting validation coverage.
- [PRETTIER_SETUP_SUMMARY.md](PRETTIER_SETUP_SUMMARY.md) documents the Prettier integration.

## Status

**Last updated:** 2026-12-20
**Project status:** Active development
