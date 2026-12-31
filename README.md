# Electronics store

## Introduction

This application uses Laravel 13, Livewire 4, Tailwind CSS 4, Fortify, and the [Flux UI](https://fluxui.dev) component library.

PHP 8.5 or later requires BCMath for exact price calculations, the GD extension with JPEG, PNG, GIF, and WebP support for product image uploads, and the Redis extension for Redis-backed cache, sessions, and queues. The Docker image includes these extensions. A non-Docker setup also needs a Redis server reachable at `REDIS_HOST` and `REDIS_PORT`.

## Project structure

- See the [agent guide](AGENTS.md), [internal project organization](docs/project-structure.md), [architecture and application flows](docs/architecture.md), and [development and validation](docs/validation.md).
- `app/Http/Controllers`, `app/Models`, and `app/Actions` contain the application's PHP code.
- `resources/views/pages` contains full-page Livewire components and authentication views.
- `resources/views/layouts` contains the application and authentication layouts.
- `resources/views/components` contains reusable Blade components.
- `resources/views` also contains the storefront's Blade pages.
- `resources/css` and `resources/js` contain the Vite entry points.

The Livewire page routes are declared with `Route::livewire` in `routes/settings.php`. Authentication views are selected in `App\Providers\FortifyServiceProvider`.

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

Administrators can optionally upload an image when creating or editing a product. The server accepts JPEG, PNG, GIF, and WebP up to 2 MiB and 4096 × 4096 pixels, checks the detected type and dimensions, and attempts to decode the image with GD. Files are stored on Laravel's public disk under generated names and content-derived extensions.

The original file is retained without re-encoding or sanitizing its contents, including metadata and GIF animation. Existing uploads are not revalidated, and replacing an image does not remove the previous file.

Image URLs come from the public disk: `APP_URL` followed by `/storage`, unless `PUBLIC_STORAGE_URL` sets another base URL. The Content Security Policy allows images from that origin. A local installation needs `php artisan storage:link` to expose the public disk; the Docker image already includes the link.

**Existing installations that served images from another path** (the product page previously used `https://www.p41t.com/storage/app/public`) must set `PUBLIC_STORAGE_URL` to that base URL before deploying, or expose the files at `/storage`.

## Passkeys and frontend tooling

Passkey sign-in is optional; password sign-in and two-factor authentication remain available. Users can register and remove passkeys from **Settings → Security**. WebAuthn requires HTTPS, except on `localhost`; set `APP_URL` to the exact origin users visit, and keep `APP_KEY` stable because it is used to derive passkey user handles.

### Upgrading application identifiers

Application entities, pivots, and passkeys use UUIDv7 identifiers. The migrations replace older identifiers, including numeric passkey IDs, and update application relationships; existing UUIDv7 IDs remain unchanged. Laravel's internal queue, session, and migration IDs retain their framework formats.

Before deploying the migrations:

1. Back up the database and verify that it can be restored. Keep `APP_KEY` and any `PASSKEYS_USER_HANDLE_SECRET` unchanged.
2. Process or replace queued jobs containing old IDs, and plan to update existing links and external references containing changed IDs.
3. Stop all application instances and queue workers, and run migrations in maintenance mode. Conversion of existing IDs supports MySQL and SQLite; other database drivers fail if conversion is needed. MySQL temporarily disables foreign-key checks, so concurrent writes are unsafe.

For migrated users with passkeys, the migration preserves the existing WebAuthn user handle from a stored credential. Invalid or missing credential handles cause the migration to fail rather than silently replacing them. Database sessions belonging to users whose IDs change are deleted, so those users must sign in again when using database sessions.

The identifier conversion is irreversible: restore the backup to recover old IDs. Rollback refuses to remove preserved passkey user handles while any remain. If a migration fails, investigate and correct the cause before retrying; the identifier updates are transactional, although schema changes may already have been applied.

The frontend uses Vite Plus and pnpm 12.31.0. Install dependencies with `pnpm install --frozen-lockfile`, then run `pnpm run dev` or `pnpm run build` with Node `^22.18.0`, `^24.11.0`, or `>=26.0.0`; Docker builds use Node 26. Only update to dependency releases published at least 24 hours earlier; see the [validation guide](docs/validation.md#dependency-updates) for the Docker update procedure and checks.

### Upgrading store schema names

The store schema migration renames the application tables and columns to English without replacing their data. Existing migration filenames remain unchanged. Store URLs, route names, and form field names are now English; previous Catalan URLs and form field names are no longer supported. Update bookmarks, external links, integrations, and code that refers to the renamed routes, form fields, model relationships, models, or views. The [architecture guide](docs/architecture.md) lists the routes and database name changes.

Before deploying, back up the database and verify that it can be restored. Drain or replace queued jobs and other persisted payloads that refer to the old model class names. Stop all application instances and workers, then run migrations in maintenance mode; do not mix old and new application versions against the same database.

Schema renames may fail partway through, and MySQL schema changes are not transactional. If that happens, restore the backup before retrying. To roll back, back up first, stop the application and workers, and roll back the schema migration together with the application version. Laravel's default rollback reverts the entire last migration batch, which may include earlier migrations that drop tables; verify migration status and the recovery plan first.

### Upgrading order prices and account deletion

The order-price migration converts catalog prices from floating point to two-decimal `DECIMAL`, records a unit price for each confirmed order line, prevents duplicate lines, and allows retained orders to be detached when their user is deleted. Prices already lost to floating-point rounding cannot be recovered. Existing confirmed lines receive the **current catalog price**, not their unavailable historical price; open carts continue using current prices until confirmation.

Before deploying, verify a database backup can be restored, stop application instances and workers, and run migrations in maintenance mode. The migration stops before schema changes if any order contains duplicate product lines or a user has multiple open carts; review and reconcile these records manually without discarding needed data, then retry. MySQL schema changes are not transactional: if a later step fails, restore the backup before retrying. Do not mix application versions.

Rollback refuses to discard saved unit prices or orders detached from deleted users; restoring a backup is required in those cases. Laravel may roll back an entire migration batch, so inspect migration status and plan recovery before running a rollback.

Deleting an account removes the user, passkeys, existing password-reset tokens, and database sessions, while retaining orders without the user ID. Other session backends lose access when they next resolve the deleted user. Orders, backups, logs, or requests already in progress may still contain personal information; this is not a guarantee of legal anonymization.

### Upgrading order collection tracking

The collection migration adds a nullable collection timestamp. All previously confirmed orders are initially considered pending collection, including orders collected before this feature; administrators must reconcile those orders. Open carts are not pending collections. Customers can review their confirmed orders and their collection status; administrators can mark pending orders as collected. Order lists display when the cart was created, not when it was confirmed.

Back up the database before migrating. Docker Compose runs migrations at startup. Rollback refuses to remove the collection column once a collection has been recorded; restore a backup if that information must be recovered. Check migration batches before any rollback, as other migrations in the batch may also be reverted.

### Upgrading hidden-product cart cleanup

The migration permanently removes hidden products and products in hidden sections from open carts, without changing confirmed orders. Hiding a product or section and moving a product to a hidden section also remove affected open-cart lines. Publishing it again does not restore those lines.

Before upgrading, verify a database backup can be restored, stop application instances and workers, and run migrations in maintenance mode. Do not mix application versions: an older instance can add hidden products back to a cart. Docker Compose runs migrations and the seeder at startup. The cleanup cannot be reversed; its rollback deliberately fails, and recovering removed lines requires restoring a backup. Check migration batches before any rollback.

## Running with Docker

Docker Compose runs the Laravel application with Apache, a persistent MySQL database, and Redis for cache, sessions, and queues.

**Existing MySQL 8.4 installations:** back up the database before upgrading. MySQL 26.10 cannot be assumed to upgrade an existing 8.4 data directory directly. Follow the [MySQL upgrade documentation](https://dev.mysql.com/doc/refman/en/upgrade-paths.html), or restore a logical backup into a new MySQL 26.10 volume before starting this configuration. Do not remove the existing `db_data` volume without verifying the backup.

1. Copy `.env.example` to `.env` if you do not already have a local `.env`.
2. Generate an application key:

   ```powershell
   docker compose run --rm app php artisan key:generate --show
   ```

   Put the displayed value in `.env` as `APP_KEY=...`.
3. Build and start the containers:

   ```powershell
   docker compose up --build -d
   ```

The application is available at <http://localhost:8080>. Database migrations and seeders run when the application container starts. Use `docker compose down` to stop the services; MySQL and Redis data remain in the `db_data` and `redis_data` volumes.

Uploaded files are kept in the `uploads` volume, mounted at `storage/app/public`. **If a container created before this volume existed holds uploads, copy them out before recreating it**, then copy them into the new container:

```powershell
docker compose cp app:/var/www/html/storage/app/public ./uploads-backup
docker compose up --build -d
docker compose cp ./uploads-backup/. app:/var/www/html/storage/app/public
```

`compose.yaml` is for local development only: it seeds demonstration accounts with known passwords. It runs Redis for cache, sessions, and queues; Redis data is stored in the `redis_data` volume.

## Production with Docker

[`compose.prod.yaml`](compose.prod.yaml) is a standalone configuration; do not merge it with `compose.yaml`. It disables debugging, never runs the seeder, requires secrets instead of providing defaults, keeps uploads, MySQL, and Redis data in volumes, and publishes the application only on `127.0.0.1:8080`. Redis is password-protected and only reachable on the internal Compose network. Put a TLS-terminating reverse proxy in front of the application.

Create a `.env.production` file (ignored by Git and excluded from the image) with these values:

| Variable | Value |
| --- | --- |
| `APP_KEY` | Required. Generate it once and keep it stable. |
| `APP_URL` | Required. The public HTTPS origin. |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Required. Use strong, unique passwords. |
| `REDIS_PASSWORD` | Required. Use a strong, unique password for the internal Redis service. |
| `TRUSTED_PROXIES` | Comma-separated IP addresses or CIDR ranges of the reverse proxy, as seen by the container. Without it, Laravel does not detect HTTPS behind the proxy. |
| `PUBLIC_STORAGE_URL` | Optional base URL for product images. |
| `APP_BIND` | Optional published address and port; defaults to `127.0.0.1:8080`. |
| `MAIL_*` | Mail server settings. The default `log` mailer does not send messages. |

```powershell
docker compose --env-file .env.production -f compose.prod.yaml up --build -d
```

Migrations run at startup. Because nothing is seeded, the database starts without stores or users: register the first account and set its `admin` column to `1`, and insert stores directly in the database (the interface cannot create them, and ordering requires at least one).

The Compose project is named `botiga-prod`, so its volumes are new and empty. An existing deployment must back up its database and uploads and restore them into these volumes. Before switching an existing installation from database-backed queues, let its queued jobs finish on the old version; jobs are not migrated to Redis. Existing database-backed sessions are not copied, so users must sign in again after deployment. Redis queue and session data are persisted in its dedicated volume.

Requests for hosts other than the `APP_URL` host and its subdomains are rejected; see the [architecture guide](docs/architecture.md#trusted-hosts).

The storefront and open-order lookup use composite database indexes. Existing installations must run the new migrations (`php artisan migrate --force`); Docker Compose runs them automatically on startup.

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
docker compose --profile test run --build --rm test composer lint:fix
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

```bash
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

```bash
./vendor/bin/pest tests/Security/StaticAnalysisTest.php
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

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## License

The Laravel + Livewire starter kit is open-sourced software licensed under the MIT license.
