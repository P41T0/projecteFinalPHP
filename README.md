# Electronics store

## Main pipeline status

[![Lint](https://github.com/P41T0/projecteFinalPHP/actions/workflows/lint.yml/badge.svg?branch=main)](https://github.com/P41T0/projecteFinalPHP/actions/workflows/lint.yml?query=branch%3Amain)
[![Tests](https://github.com/P41T0/projecteFinalPHP/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/P41T0/projecteFinalPHP/actions/workflows/tests.yml?query=branch%3Amain)
[![Browser tests](https://github.com/P41T0/projecteFinalPHP/actions/workflows/browser-tests.yml/badge.svg?branch=main)](https://github.com/P41T0/projecteFinalPHP/actions/workflows/browser-tests.yml?query=branch%3Amain)
[![Security](https://github.com/P41T0/projecteFinalPHP/actions/workflows/security.yml/badge.svg?branch=main)](https://github.com/P41T0/projecteFinalPHP/actions/workflows/security.yml?query=branch%3Amain)
[![Static analysis](https://github.com/P41T0/projecteFinalPHP/actions/workflows/static-analysis.yml/badge.svg?branch=main)](https://github.com/P41T0/projecteFinalPHP/actions/workflows/static-analysis.yml?query=branch%3Amain)
[![CodeQL](https://github.com/P41T0/projecteFinalPHP/actions/workflows/codeql.yml/badge.svg?branch=main)](https://github.com/P41T0/projecteFinalPHP/actions/workflows/codeql.yml?query=branch%3Amain)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

| Item | Current state |
| --- | --- |
| Branch | [`main`](https://github.com/P41T0/projecteFinalPHP/tree/main) |
| Latest commit | [`ef505a0`](https://github.com/P41T0/projecteFinalPHP/commit/ef505a0e682af2023eade2f5ae51ae808fce2084) - merge of pull request [#77](https://github.com/P41T0/projecteFinalPHP/pull/77) |
| Merged | 2027-01-02 |
| Snapshot workflow runs | Linter, PHP tests, browser tests, security, static analysis, and CodeQL passed |
| Branch protection | Not configured publicly |

The table is a snapshot of the merge commit. The badges above show live workflow results for `main`; open the [Actions page](https://github.com/P41T0/projecteFinalPHP/actions) for run details.

## Introduction

This application uses Laravel 13, Livewire 4, Tailwind CSS 4, Fortify, and the [Flux UI](https://fluxui.dev) component library.

PHP 8.5 or later requires BCMath for exact price calculations, the GD extension with JPEG, PNG, GIF, and WebP support for product image uploads, and the Redis extension for Redis-backed cache, sessions, and queues. The Docker image includes these extensions. A non-Docker setup also needs a Redis server reachable at `REDIS_HOST` and `REDIS_PORT`.

## Project structure

- Start with the [documentation index](DOCUMENTATION.md) to find setup, architecture, operations, testing, and contribution guides.
- See the [agent guide](AGENTS.md), [internal project organization](docs/project-structure.md), [architecture and application flows](docs/architecture.md), and [development and validation](docs/validation.md).
- `app/Http/Controllers`, `app/Models`, and `app/Actions` contain the application's PHP code.
- `app/Livewire` contains the full-page components for the storefront, administration, and authentication screens.
- `resources/views/livewire` contains their views; `resources/views/pages` contains the account settings pages.
- `resources/views/layouts` contains the application and authentication layouts.
- `resources/views/components` contains reusable Blade components.
- `resources/css` and `resources/js` contain the Vite entry points.

The Livewire page routes are declared with `Route::livewire` in `routes/web.php` and `routes/settings.php`. Fortify routes render the authentication components selected in `App\Providers\FortifyServiceProvider`; their forms post to Fortify.

The obsolete Volt provider was removed because the application uses Livewire 4 page components and does not depend on `livewire/volt`.

The default application name is `Electronics store`. Existing installations keep their configured `APP_NAME`; update it in the deployment environment if necessary. It is also used in notification titles and, by default, the mail sender name.

## Languages

The interface supports Catalan, Spanish, and English. The language switcher stores the selection in the session; catalog names and descriptions are stored separately for each language. See the [architecture guide](docs/architecture.md#authentication-and-locale) for translation conventions and limitations.

## Official Documentation

- [Laravel 13](https://laravel.com/docs/13.x)
- [Livewire 4](https://livewire.laravel.com/docs/4.x)
- [Tailwind CSS 4](https://tailwindcss.com/docs)

## Deprecation warnings

Laravel follows its standard default and discards deprecation logs when `LOG_DEPRECATIONS_CHANNEL=null`. To see them locally, set `LOG_DEPRECATIONS_CHANNEL=single` in `.env`; in container deployments, `stderr` is also suitable. The test environment sends Laravel deprecation logs to `stderr`.

## Product images

Administrators can attach up to five images to a product when creating or editing it. On the edit form, each image has a position (position 1 is the main image shown in the catalog) and a remove option; new uploads are appended. The server accepts JPEG, PNG, GIF, and WebP up to 2 MiB and 4096 × 4096 pixels each, checks the detected type and dimensions, and attempts to decode every image with GD. Files are stored on Laravel's public disk under generated names and content-derived extensions. PHP (`docker/php-uploads.ini`) and Nginx accept requests of up to 12 MiB so that five full-size images fit in one submission; non-Docker setups need a matching `post_max_size`.

The original file is retained without re-encoding or sanitizing its contents, including metadata and GIF animation. Existing uploads are not revalidated. A queued job generates WebP copies of each image (up to 480 and 1024 pixels on the longest edge) and records them in `product_images`; pages use the original until a copy is available. Removing an image deletes its files after the database transaction succeeds; a deletion failure is logged without rejecting the successful catalog update.

Image URLs come from the public disk: `APP_URL` followed by `/storage`, unless `PUBLIC_STORAGE_URL` sets another base URL. The Content Security Policy allows images from that origin. A local installation needs `php artisan storage:link` to expose the public disk; the Docker image already includes the link.

The product page shows a thumbnail gallery when a product has several images. The catalog and product pages show a bundled placeholder when a product has no image or its stored files are unavailable.

**Existing installations that served images from another path** (the product page previously used `https://www.p41t.com/storage/app/public`) must set `PUBLIC_STORAGE_URL` to that base URL before deploying, or expose the files at `/storage`.

## Passkeys and frontend tooling

Passkey sign-in is optional; password sign-in and two-factor authentication remain available. Users can register and remove passkeys from **Settings → Security**. WebAuthn requires HTTPS, except on `localhost`; set `APP_URL` to the exact origin users visit, and keep `APP_KEY` stable because it is used to derive passkey user handles.

The frontend uses Vite Plus and pnpm 12.31.0. Install dependencies with `pnpm install --frozen-lockfile`, then run `pnpm run dev` or `pnpm run build` with Node `^22.18.0`, `^24.11.0`, or `>=26.0.0`; Docker builds use Node 26. Only update to dependency releases published at least 24 hours earlier; see the [validation guide](docs/validation.md#dependency-updates) for the Docker update procedure and checks.

## Database migrations

Docker Compose runs `php artisan migrate --force` in a dedicated migration service before starting application containers and queue workers. The [upgrade notes](docs/upgrading.md) describe schema and data migrations and their deployment precautions, including the irreversible normalization of negative inventory and price values.

## Running with Docker

Docker Compose runs Nginx with PHP-FPM, a persistent MySQL database, and Redis for cache, sessions, and queues.

**Existing MySQL 8.4 installations:** back up the database before upgrading. MySQL 26.10 cannot be assumed to upgrade an existing 8.4 data directory directly. Follow the [MySQL upgrade documentation](https://dev.mysql.com/doc/refman/en/upgrade-paths.html), or restore a logical backup into a new MySQL 26.10 volume before starting this configuration. Do not remove the existing `db_data` volume without verifying the backup.

1. Copy `.env.example` to `.env` if you do not already have a local `.env`.
2. Generate an application key:

   ```powershell
   docker compose run --rm --no-deps app php artisan key:generate --show
   ```

   Put the displayed value in `.env` as `APP_KEY=...`.
3. Build and start the containers:

   ```powershell
   docker compose up --build -d
   ```

The local Compose configuration separates startup work from the application
container. `migrate` runs migrations and the demonstration seeder once each
container project starts, while `worker` runs Redis-backed queue jobs. The
application waits for the migration service and exposes liveness and readiness
checks at `/up` and `/health/ready`.

The application is available at <https://localhost:8443>. HTTP on <http://localhost:8080> redirects to HTTPS, preserving the path and query; an initial HTTP request is not encrypted. Both ports bind only to `127.0.0.1`. Set `APP_PORT` and `HTTPS_PORT` to change them, and set `APP_URL` to the corresponding `https://localhost:<HTTPS_PORT>` origin in `.env`; Nginx refuses to start if they disagree. Existing installations must update `APP_URL` themselves; do not regenerate `APP_KEY`. Changing the origin may require signing in again and re-registering passkeys.

As an additional safeguard, Laravel redirects HTTP requests to the configured HTTPS `APP_URL` with status 308. Both Docker configurations enable this check. Outside Docker, it is disabled by default; set `ENFORCE_HTTPS=true` and an HTTPS `APP_URL` to enable it.

Nginx automatically creates a self-signed certificate for `localhost` and `127.0.0.1` in the persistent `local_tls` volume, checks it at startup, and renews it before expiry. It logs generation and renewal errors; inspect `docker compose logs nginx` if startup or renewal fails. The private key remains inside the volume and is not included in the repository. Do not copy it or use it for production.

**The browser will warn that this certificate is not trusted.** No authority is installed in Windows or the browser, and renewal produces a new certificate. This is expected, not a browser or server failure. Let’s Encrypt cannot issue certificates for localhost; a trusted certificate requires a controlled public domain or explicitly installing local trust. For browser automation and load tests, see the isolated test instructions in the [validation guide](docs/validation.md).

Local Nginx suppresses HSTS: with nonstandard ports, HSTS would upgrade HTTP on port 8080 to HTTPS on the same port instead of following the redirect to 8443. A previously saved HSTS policy for `localhost` may need to be removed from the browser. Production HSTS behavior is unchanged.

Database migrations and seeders run in the migration service. Use `docker compose down` to stop the services; MySQL, Redis, uploads, and the local certificate remain in their volumes.

On an empty database the demonstration seeder creates 12 pickup stores, 12 sections, 120 products with stock in every store, and three to five images per product. The images are flat illustrations that the seeder draws with GD and writes to the public disk, so no external files are needed. Expect the first start to take a little longer. Existing databases are left unchanged; to load the larger catalog locally, recreate the disposable local volumes with `docker compose down -v` (this **deletes** all local data and uploads).

Uploaded files are kept in the `uploads` volume, mounted at `storage/app/public`. **If a container created before this volume existed holds uploads, copy them out before recreating it**, then copy them into the new container:

```powershell
docker compose cp app:/var/www/html/storage/app/public ./uploads-backup
docker compose up --build -d
docker compose cp ./uploads-backup/. app:/var/www/html/storage/app/public
```

`compose.yaml` is for local development only: it seeds demonstration accounts with known passwords. It runs Redis for cache, sessions, and queues; Redis data is stored in the `redis_data` volume.

Optional free Docker profiles add containerized infrastructure:

```powershell
docker compose --profile object-storage up -d rustfs rustfs-init
docker compose --profile security-tools up -d clamav
docker compose --profile observability up -d jaeger otel-collector
docker compose --profile backup up -d backup
docker compose --profile load-test run --rm k6
```

- RustFS provides S3-compatible product storage on ports 9000/9001.
- ClamAV provides asynchronous TCP malware scanning on port 3310.
- Jaeger is available at <http://127.0.0.1:16686> with OTLP collection on port 4318.
- k6 runs public-route load tests with 10 VUs for 30 seconds.
- The backup profile writes daily MySQL dumps to a Docker volume and retains seven days.

## Production with Docker

[`compose.prod.yaml`](compose.prod.yaml) is a standalone configuration; do not merge it with `compose.yaml`. It disables debugging, never runs the seeder, requires secrets instead of providing defaults, keeps uploads, MySQL, and Redis data in volumes, and publishes Nginx only on `127.0.0.1:8080`. PHP-FPM is private to the Compose network, and Redis is password-protected and private. Put a TLS-terminating reverse proxy in front of Nginx.

Create a `.env.production` file (ignored by Git and excluded from the image) with these values:

| Variable | Value |
| --- | --- |
| `APP_KEY` | Required. Generate it once and keep it stable. |
| `APP_URL` | Required. The public HTTPS origin. |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Required. Use strong, unique passwords. |
| `DB_MIGRATION_USERNAME`, `DB_MIGRATION_PASSWORD` | Optional migration-only credentials. Falls back to `DB_USERNAME` and `DB_PASSWORD` when omitted. |
| `REDIS_PASSWORD` | Required. Use a strong, unique password for the internal Redis service. |
| `TRUSTED_PROXIES` | Comma-separated IP addresses or CIDR ranges of the reverse proxy, as seen by the container. Without it, Laravel does not detect HTTPS behind the proxy and HTTPS enforcement can cause a redirect loop. |
| `PUBLIC_STORAGE_URL` | Optional base URL for product images. |
| `APP_BIND` | Optional published address and port; defaults to `127.0.0.1:8080`. |
| `MAIL_*` | Mail server settings. The default `log` mailer does not send messages. |

```powershell
docker compose --env-file .env.production -f compose.prod.yaml up --build -d
```

The dedicated `migrate` service runs migrations before the application or
queue worker starts. It never runs the seeder. Because nothing is seeded, the
database starts without stores or users: register the first account and set its
`admin` column to `1`, and insert stores directly in the database (the interface
cannot create them, and ordering requires at least one).

The Compose project is named `botiga-prod`, so its volumes are new and empty. An existing deployment must back up its database and uploads and restore them into these volumes. Before switching an existing installation from database-backed queues, let its queued jobs finish on the old version; jobs are not migrated to Redis. Existing database-backed sessions are not copied, so users must sign in again after deployment. Redis queue and session data are persisted in its dedicated volume.

Requests for hosts other than the `APP_URL` host and its subdomains are rejected; see the [architecture guide](docs/architecture.md#trusted-hosts).

The storefront, order history, pending collections, and inventory lookups use composite database indexes. The dedicated Compose migration service applies future migrations before application containers and queue workers start.

Operational outage procedures are collected in [docs/runbooks.md](docs/runbooks.md).

## Testing

### Run PHP Tests

Run the test suite in its own PHP container with:

```powershell
docker compose --profile test run --build --rm test
```

This runs the PHP test suite including:
- Security analysis tests
- Formatting tests (PHP, JavaScript, CSS)
- Feature and unit tests
- Pest test suite

### Code Quality & Formatting

#### PHP Code Formatting (Pint)

Check PHP formatting without modifying files:

```powershell
docker compose --profile test run --build --rm test composer test:lint
```

Fix PHP formatting:

```powershell
docker compose --profile test run --build --rm test composer lint
```

#### JavaScript & CSS Formatting (Prettier)

Check JavaScript/CSS formatting:

```powershell
pnpm run format:check
```

Fix JavaScript/CSS formatting:

```powershell
pnpm run format
```

#### Check All Formatting (Pint + Prettier)

Run both PHP and JavaScript/CSS formatting checks:

```powershell
composer test:format
```

### Security Testing

The application includes a security analysis suite covering:

- Dangerous functions (eval, exec, system, etc.)
- Weak random functions
- SQL injection patterns
- Mass assignment vulnerabilities
- Input validation
- Authorization checks
- Sensitive data logging
- Hardcoded credentials
- Path traversal vulnerabilities
- CSRF protection
- Security headers
- Database query parameters

Run security tests only:

```powershell
php artisan test tests/Security/StaticAnalysisTest.php
```

For detailed security information, see:
- [Security Analysis Guide](docs/static-analysis.md)
- [Security tests](tests/Security/StaticAnalysisTest.php)
- [Vulnerability reporting](SECURITY.md)

### Browser and localization testing

The Playwright suite tests public, authenticated, administration, and localized pages and key browser workflows. It is implemented in [tests/e2e/](tests/e2e/).

Run it only against a disposable application and database using the commands in [docs/validation.md](docs/validation.md#test-starting-points); the tests create users, orders, and products. The `browser-tests.yml` workflow runs the same suite without an external browser-test repository or token.

### Code Formatting Guide

See [Formatting Documentation](docs/formatting.md) for:
- Pint (PHP) and Prettier (JavaScript/CSS) configuration
- How to run formatters locally
- CI/CD integration
- Conflict avoidance strategies
- Troubleshooting

The lint workflow runs Pint checks on pushes to and pull requests targeting `develop` or `main`; formatting violations fail the job. The other [CI workflows](docs/ci.md) cover security and dependency audits and test the Docker images without publishing them. See the [validation guide](docs/validation.md) for local test commands.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for project-specific contribution and validation guidance.

## Code of Conduct

Please review and abide by the project [Code of Conduct](CODE_OF_CONDUCT.md).

## License

This project is open-sourced software licensed under the [MIT license](LICENSE).
