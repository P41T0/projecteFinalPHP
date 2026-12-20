# Development and validation

See the [README](../README.md) for requirements, installation, and Docker. The commands below assume dependencies are installed and a suitable test environment is available.

See the [CI guide](ci.md) for workflow triggers, Docker image targets, automated security checks, and dependency audits.

## Development

```powershell
composer dev
```

This starts the Laravel server, queue listener, and Vite. For frontend development alone, use `pnpm run dev`; to build assets, use `pnpm run build`. `composer setup` also generates `APP_KEY` and runs migrations: read the precautions in [AGENTS.md](../AGENTS.md) before using it on an existing installation.

## Dependency updates

Update dependencies in Docker so the PHP and Node versions match the project images. The Composer command applies a 24-hour release cooldown; pnpm uses `minimumReleaseAge: 1440` from `pnpm-workspace.yaml`.

From the repository root in PowerShell:

```powershell
# Build the PHP image, which includes the required PHP extensions and Composer
docker build --target app-test -t project-tests:local .

# Update composer.lock, excluding versions published in the last 24 hours
$mount = "type=bind,source=$($PWD.Path),target=/var/www/html"
docker run --rm --mount $mount -w /var/www/html -e 'COMPOSER_POLICY_COOLDOWN_PERIOD=24 hours' project-tests:local composer update --no-interaction --no-scripts --no-install --no-progress

# Update package.json and pnpm-lock.yaml under the workspace's 24-hour policy
$mount = "type=bind,source=$($PWD.Path),target=/app"
docker run --rm --mount $mount -w /app node:26-alpine sh -c 'npm install --global pnpm@12.30.1 --allow-scripts=pnpm && pnpm update --latest --lockfile-only --reporter=append-only'
```

Composer resolves within the constraints in `composer.json`; pnpm's `--latest` option can upgrade across major versions and rewrites the selected ranges in `package.json`. Review the manifest and lockfile diffs and the packages' upgrade notes, then run the checks below, including both dependency audits.

## Checks

```powershell
# One test file
php artisan test tests/Feature/StoreEndpointsTest.php

# Check PHP formatting without changing files
composer test:lint

# Clear configuration, check formatting, and run the complete suite
composer test

# Build frontend assets
pnpm run build
```

`composer lint` applies Pint and may modify files; `composer test:lint` only checks formatting. Feature tests use Pest and `RefreshDatabase` through `tests/Pest.php`. By default, `phpunit.xml` configures in-memory SQLite, array session and cache stores, array mail, and a synchronous queue. Do not assume an SQLite test validates every MySQL behavior.

Run the full Pint check in Docker with:

```powershell
docker compose --profile test run --build --rm test composer test:lint
```

The lint workflow runs the same non-mutating check in the `app-test` Docker image on pushes and pull requests targeting `develop` or `main`; formatting violations fail the job.

### Security and dependency audits

The security workflow runs CodeQL on PHP and GitHub Actions workflows and scans application code with Semgrep. It builds the PHP test and frontend Docker stages, then runs Composer and pnpm dependency audits; reported vulnerable dependencies fail the audit job.

Run the dependency audits locally in the same container stages with:

```powershell
docker build --target app-test -t project-php-audit .
docker run --rm project-php-audit composer audit

docker build --target frontend-build -t project-frontend-audit .
docker run --rm project-frontend-audit pnpm audit
```

### Test starting points

| Change | Starting point |
| --- | --- |
| Catalog, administration, inventory, or cart | `tests/Feature/StoreEndpointsTest.php`: validation, permissions, ownership, data, and queries. |
| Product image uploads | `tests/Feature/StoreEndpointsTest.php`: rejected disguised and malformed files, size and dimension limits, supported formats, and generated storage names. |
| Locale or error pages | `tests/Feature/LocalizationTest.php`, `tests/Feature/ErrorPagesTest.php`. |
| Login, registration, recovery, or two-factor authentication | `tests/Feature/Auth/` and `tests/Feature/Settings/TwoFactorAuthenticationTest.php`. |
| Profile, appearance, password, or passkeys | `tests/Feature/Settings/`. |
| UUIDs or passkey migration | `tests/Feature/UuidIdsTest.php`, `tests/Feature/PasskeyIdMigrationTest.php`; run these on both SQLite and a disposable MySQL database. |

For tests in a disposable container, run `docker compose --profile test run --build --rm test`. CI in `.github/workflows/tests.yml` builds both the `app` production image and the `app-test` image, runs Pest on PHP 8.5 and 8.6, and checks migrations, seeding, rollback, and tests with a disposable MySQL service. It builds but does not publish the images. `.github/workflows/security.yml` runs CodeQL and Semgrep and audits Composer and pnpm dependencies. The browser workflow only runs when its token is available and uses an external suite; do not assume browser tests are available locally.

For focused SQLite validation of identifier migration and passkey authentication in Docker, run:

```powershell
docker compose --profile test run --build --rm test php artisan test tests/Feature/UuidIdsTest.php tests/Feature/PasskeyIdMigrationTest.php
```

These tests cover relationship updates, unchanged UUIDv7 IDs, database-session invalidation, retry after a simulated failure, numeric passkey conversion, and authentication with a preserved WebAuthn handle. The Compose test service uses in-memory SQLite; also run these tests against a disposable MySQL database when changing the migrations, since foreign-key handling differs.

Do not run `migrate:fresh`, rollback, seeders, or other potentially destructive operations against shared or production databases. Compose runs migrations and the seeder when the application starts; the seeder skips all demonstration data if any table it checks already contains data.
