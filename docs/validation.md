# Development and validation

See the [README](../README.md) for requirements, installation, and Docker. The commands below assume dependencies are installed and a suitable test environment is available.

See the [CI guide](ci.md) for workflow triggers, Docker image targets, automated security checks, and dependency audits.

## Development

```powershell
composer dev
```

This starts the Laravel server, queue listener, and Vite. For frontend development alone, use `pnpm run dev`; to build assets, use `pnpm run build`. `composer setup` also generates `APP_KEY` and runs migrations: read the precautions in [AGENTS.md](../AGENTS.md) before using it on an existing installation.

`composer dev` uses Laravel's HTTP development server, not the Docker Nginx HTTPS setup. For that separate workflow, set `APP_URL` to its actual HTTP origin and leave `ENFORCE_HTTPS` disabled. Use the Docker setup for local HTTPS and automatic HTTP redirection.

## Dependency updates

Update dependencies in Docker so the PHP and Node versions match the project images.

The repository rejects releases published less than 24 hours ago by default:

| Tool | Setting | Notes |
| --- | --- | --- |
| Composer | `config.policy.cooldown` in `composer.json` | Requires Composer 2.11 or later; older versions do not apply it. It filters `update` and `require`, not `install` from an existing lockfile. |
| pnpm | `minimumReleaseAge: 1440` and `minimumReleaseAgeStrict: true` in `pnpm-workspace.yaml` | Also verifies the lockfile. |
| npm | `min-release-age=1` in `.npmrc` | Fallback only; use pnpm for this project. |

Command-line options and environment variables can still override these settings (for example, `composer update --no-cooldown`). Do not use them.

From the repository root in PowerShell:

```powershell
# Build the PHP image, which includes the required PHP extensions and Composer
docker build --target app-test -t project-tests:local .

# Update composer.lock, excluding versions published in the last 24 hours
$mount = "type=bind,source=$($PWD.Path),target=/var/www/html"
docker run --rm --mount $mount -w /var/www/html project-tests:local composer update --no-interaction --no-scripts --no-install --no-progress

# Update package.json and pnpm-lock.yaml under the workspace's 24-hour policy
$mount = "type=bind,source=$($PWD.Path),target=/app"
docker run --rm --mount $mount -w /app node:26-alpine sh -c 'npm install --global pnpm@12.31.0 --allow-scripts=pnpm && pnpm update --latest --lockfile-only --reporter=append-only'
```

Composer resolves within the constraints in `composer.json`; pnpm's `--latest` option can upgrade across major versions and rewrites the selected ranges in `package.json`. Review the manifest and lockfile diffs and the packages' upgrade notes, then run the checks below, including both dependency audits.

## Checks

```powershell
# One test file
php artisan test tests/Feature/StoreEndpointsTest.php

# Check PHP formatting without changing files
composer test:lint

# Check all formatting (PHP + JavaScript/CSS)
composer test:format

# Security analysis tests
php artisan test tests/Security/StaticAnalysisTest.php

# Clear configuration, check formatting, and run the complete suite
composer test

# Build frontend assets
pnpm run build
```

`composer lint` applies Pint and may modify files; `composer test:lint` only checks formatting. Feature tests use Pest and `RefreshDatabase` through `tests/Pest.php`. By default, `phpunit.xml` configures in-memory SQLite, array session and cache stores, array mail, and a synchronous queue. Do not assume an SQLite test validates every MySQL behavior.

### Code Quality Tests

#### Formatting Tests

Run all formatting checks (Pint for PHP, Prettier for JavaScript/CSS):

```powershell
composer test:format
```

Or individually:
```powershell
# PHP formatting check
composer test:lint

# JavaScript/CSS formatting check
pnpm run format:check

# Apply PHP and frontend formatting
composer lint
pnpm run format
```

See [Formatting Documentation](../docs/formatting.md) for detailed configuration and usage.

#### Security Analysis Tests

The security suite runs as part of `php artisan test`. It checks production code for common PHP/Laravel vulnerabilities and verifies that the detectors flag the fixture in `tests/Fixtures/Security/`. To run it alone:

```powershell
php artisan test tests/Security/StaticAnalysisTest.php
```

Security tests verify:
1. No dangerous functions (eval, exec, system, etc.)
2. No weak random functions used for security
3. No SQL injection patterns
4. Models have proper mass assignment protection
5. No unescaped output in views
6. Controllers check authorization
7. No sensitive data logging
8. Input validation on all controllers
9. No hardcoded credentials
10. No path traversal vulnerabilities
11. CSRF protection on forms
12. Security headers configured
13. Database queries use parameterized binding

See the [Security Analysis Guide](static-analysis.md) for detailed information.

#### Formatting Test File

Location: `tests/Feature/FormattingTest.php`

Tests:
- `test_php_code_passes_pint()` - Verifies PHP code passes Pint linting
- `test_js_css_code_passes_prettier()` - Verifies JavaScript/CSS passes Prettier
- `test_pint_and_prettier_do_not_conflict()` - Validates configuration consistency

Run the full Pint check in Docker with:

```powershell
docker compose --profile test run --build --rm test composer test:lint
```

The lint workflow runs the same non-mutating check in the `app-test` Docker image on pushes and pull requests targeting `develop` or `main`; formatting violations fail the job.

### Security and dependency audits

The CodeQL workflow analyzes GitHub Actions workflows; CodeQL does not support PHP. The security workflow scans application code with Semgrep and runs independent Composer and pnpm dependency audit jobs using the PHP test and frontend Docker stages; reported vulnerable dependencies fail the corresponding job.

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
| HTTPS enforcement or trusted proxies | `tests/Feature/HttpsEnforcementTest.php` and the trusted-proxy and transport-security cases in `tests/Feature/StoreEndpointsTest.php`. The HTTPS integration and browser checks below exercise the Docker entry point. |
| Catalog, administration, inventory, or cart | `tests/Feature/StoreEndpointsTest.php`: English routes and fields, authorization, input validation, product transaction rollback, cached catalog reuse/invalidation, hidden-product cart cleanup, exact confirmed prices, ownership, and live MySQL stock checks and deductions on confirmation. `tests/Feature/HiddenCartMigrationTest.php` checks the cleanup migration and irreversible rollback. Run these on SQLite and disposable MySQL. |
| Order history or collection | `tests/Feature/OrderHistoryTest.php` and `tests/Feature/OrderCollectionMigrationTest.php`: ownership, administrator access, pending and collected states, saved prices, existing-order migration, and guarded rollback. Run the migration and collection tests on SQLite and disposable MySQL. |
| Product image uploads | `tests/Feature/StoreEndpointsTest.php`: rejected disguised and malformed files, size and dimension limits, supported formats, generated storage names, gallery ordering and limits, and malware rejection. `tests/Feature/ProductImagesMigrationTest.php` covers moving existing images into galleries and rolling back. |
| Locale or error pages | `tests/Feature/LocalizationTest.php`, `tests/Feature/ErrorPagesTest.php`: locale selection, migration of the legacy session key, PHP translation keys, absence of JSON phrase catalogs, matching application keys and placeholders, validation messages, and localized errors from matched web routes. Storefront, cart, and administration localization is also covered by `tests/Feature/StoreEndpointsTest.php`. |
| Login, registration, recovery, or two-factor authentication | `tests/Feature/Auth/` and `tests/Feature/Settings/TwoFactorAuthenticationTest.php`; login tests cover localized generic credential failures in rendered pages and JSON responses, missing fields, and two-factor accounts. Registration tests cover invalid input, duplicate emails, and rejected admin assignment. |
| Profile, appearance, password, or passkeys | `tests/Feature/Settings/`. |
| Browser pages and workflows | `tests/e2e/pages.spec.ts`, `tests/e2e/workflows.spec.ts`, and `tests/e2e/mobile.spec.ts` (phone viewport, bottom navigation, gallery, and horizontal overflow); Playwright covers page rendering, same-origin font loading under CSP, checkout, authentication, product publishing, language selection, and administration access. Order confirmation's stock availability and inventory mutations are covered by `tests/Feature/StoreEndpointsTest.php`; run the inventory confirmation tests against disposable MySQL as well when changing its locking behavior. |
| UUIDs or passkey migration | `tests/Feature/UuidIdsTest.php`, `tests/Feature/PasskeyIdMigrationTest.php`; run these on both SQLite and a disposable MySQL database. |
| Nonnegative data migration | `tests/Feature/NonnegativeInventoryMigrationTest.php`; run on SQLite and disposable MySQL to check existing data, prefixed tables, constraints, retry, and rollback. |
| Store schema or order-price migration | `tests/Feature/StoreSchemaMigrationTest.php`; run on both SQLite and a disposable MySQL database to check data, duplicate preflight, price backfill, foreign keys, indexes, and guarded rollback. |

For tests in a disposable container, run `docker compose --profile test run --build --rm test`. This runs all tests, including historical migration checks. CI selects the PHP, MySQL, browser, and historical migration checks according to changed files; see the [CI guide](ci.md#test-selection). The database-backed tests still initialize their own disposable database with the current migrations. `.github/workflows/security.yml` runs Semgrep and audits Composer and pnpm dependencies.

## Disposable load test

Run the public-route smoke/load script only against a disposable application:

```powershell
docker compose cp nginx:/etc/nginx/local-tls/current/cert.pem "$env:TEMP\store-local-cert.pem"
.\scripts\load-test.ps1 -CertificatePath "$env:TEMP\store-local-cert.pem" -Requests 100 -Concurrency 10
```

The script uses the explicitly provided public certificate to verify TLS and reports status counts, elapsed time, average latency, and p95 latency for `/`, `/health/live`, and `/health/ready`. Copy the certificate again after renewal. The optional k6 profile bypasses certificate verification only for its disposable load test. Neither test is a substitute for MySQL and Redis capacity testing.

## Database backup and restore

Create a MySQL logical backup with:

```powershell
.\scripts\mysql-backup.ps1 -Project botiga-prod -ComposeFile compose.prod.yaml
```

Restore explicitly with:

```powershell
.\scripts\mysql-backup.ps1 -Project botiga-prod -ComposeFile compose.prod.yaml -RestoreFile './backups/mysql-20270102-120000.sql' -Yes
```

A restore is destructive and requires `-Yes`. Test restores against a disposable
database before changing production data. Backups do not include uploaded files
or Redis data. The database-backed tests still initialize their own disposable database with the current migrations. `.github/workflows/security.yml` runs Semgrep and audits Composer and pnpm dependencies.

The browser workflow runs the local Playwright suite without an external test repository. It checks Catalan, Spanish, and English, as well as checkout, login and logout, product publication, the language selector, and customer access restrictions. Workflow tests reuse one administrator session per worker and use separate customer contexts to avoid exhausting the login rate limit. The concurrent browser requests exercise competing operations but do not guarantee that their transactions overlap. They complement, rather than replace, checks against a disposable MySQL database.

These tests register users and create orders and products, and rely on the demonstration seeder. **Never point them at a shared or production application or database.** Use a fresh, isolated Compose project and ensure the HTTP (8080), HTTPS (8443), and Mailpit web (8025) ports are free. Override `APP_PORT`, `HTTPS_PORT`, and `MAILPIT_WEB_PORT` as needed, and keep `APP_URL` and `E2E_BASE_URL` consistent with the HTTPS port. From a separate PowerShell session, run:

```powershell
$project = "store-e2e-$([guid]::NewGuid().ToString('N'))"
$env:COMPOSE_PROJECT_NAME = $project
$env:APP_KEY = "base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="
$env:APP_PORT = "8080"
$env:HTTPS_PORT = "8443"
$env:APP_URL = "https://localhost:8443"
$env:APP_ENV = "local"
$env:MAIL_MAILER = "smtp"
$env:MAIL_HOST = "mailpit"
$env:MAIL_PORT = "1025"
docker compose --profile e2e up --build -d mailpit nginx worker
# After the services are ready, run this from a Bash shell with the same environment:
# bash scripts/test-local-https.sh
pnpm install --frozen-lockfile
pnpm exec playwright install chromium
$env:E2E_BASE_URL = "https://localhost:8443"
$env:E2E_HTTP_URL = "http://localhost:8080"
$env:E2E_INSECURE_TLS = "1"
$env:E2E_MAILPIT_API_URL = "http://127.0.0.1:8025"
pnpm run test:e2e
docker compose down --volumes
```

Wait for Nginx and the app to finish starting and for Mailpit to be ready before starting Playwright. `E2E_INSECURE_TLS=1` bypasses browser certificate validation only for this disposable test; it does not install trust or test TLS authentication. Mailpit captures registration-verification messages so the browser tests exercise the real signed verification flow without external credentials or delivery. The final command removes only this newly created project's volumes; never use it with an existing project whose data must be retained. The checkout test confirms a pickup order; it does not test payment. Inventory deduction is covered by feature tests.

Run `bash scripts/test-local-https.sh` against the same disposable project while it is running. It verifies the certificate explicitly with `curl --cacert`, checks redirects, HTTPS headers, the application and certificate renewal. It forces a new certificate, so do not run it against an environment whose current certificate must be retained. Bash, Docker, curl, and OpenSSL are required; CI runs it before Playwright.

Run `bash scripts/test-db-health.sh` against the running disposable project to check that the database health check accepts the configured database and credentials and rejects invalid ones. The browser workflow runs this check and prints container logs before cleanup if startup or tests fail.

For focused localization, storefront, error-page, and password sign-in checks in a disposable SQLite container, run:

```powershell
docker compose --profile test run --build --rm test php artisan test tests/Feature/LocalizationTest.php tests/Feature/ErrorPagesTest.php tests/Feature/StoreEndpointsTest.php tests/Feature/Auth/AuthenticationTest.php
```

For focused SQLite validation of the store schema rename, identifier migration, and passkey authentication in Docker, run:

```powershell
docker compose --profile test run --build --rm test php artisan test tests/Feature/StoreSchemaMigrationTest.php tests/Feature/UuidIdsTest.php tests/Feature/PasskeyIdMigrationTest.php
```

The schema test checks existing records, renamed columns, foreign-key enforcement, and rollback. The identifier and passkey tests cover relationship updates, unchanged UUIDv7 IDs, database-session invalidation, retry after a simulated failure, numeric passkey conversion, and authentication with a preserved WebAuthn handle. The Compose test service uses in-memory SQLite; also run these tests against a disposable MySQL database when changing the migrations, since foreign-key handling differs. The MySQL job in `.github/workflows/tests.yml` shows the required test environment and selects historical migration checks when relevant.

Do not run `migrate:fresh`, rollback, seeders, or other potentially destructive operations against shared or production databases. Compose runs migrations and the seeder when the application starts; the seeder skips all demonstration data if any table it checks already contains data.
