# Internal Project Organization

This document describes where each responsibility lives and which path an HTTP request follows inside the application. For detailed runtime behavior, see the [architecture guide](architecture.md).

## Overview

The project is a Laravel application using Blade and Livewire components. Laravel manages routes and service registration, Livewire components prepare domain operations, models represent entities and relationships, and views render the interface.

```text
HTTP request
  -> public/index.php
  -> bootstrap/app.php
  -> web and route middleware
  -> routes/web.php or routes/settings.php
  -> controller or Livewire page
  -> Eloquent model and database
  -> Blade view
  -> HTTP response
```

## Bootstrapping and configuration

| Path | Responsibility |
| --- | --- |
| `public/index.php` | HTTP entry point and Laravel application bootstrap. |
| `bootstrap/app.php` | Registers routes, `/up`, web middleware, and the `admin` alias. |
| `bootstrap/providers.php` | Registers application service providers. |
| `config/` | Laravel, authentication, database, service, and package configuration. |
| `config/fortify.php` | Enabled Fortify features such as registration, recovery, verification, 2FA, and passkeys. |
| `.env.example` | Environment-variable template. Never edit or publish `.env` as source content. |
| `composer.json` | PHP dependencies and Composer development, formatting, and test scripts. |
| `package.json` | Frontend dependencies and Vite/Prettier scripts. |
| `pnpm-workspace.yaml` | pnpm dependency policy and minimum release age. |

`AppServiceProvider` registers the passkey model, immutable dates, password defaults, and production destructive-command protection. `FortifyServiceProvider` registers authentication actions and selects the authentication page components.

Local and production containers use Nginx and PHP-FPM. Local Nginx terminates
TLS with a self-signed certificate; production expects an external TLS proxy.

## Routes and middleware

The main route files are:

- `routes/web.php`: storefront and administration Livewire pages, health checks, and locale.
- `routes/settings.php`: Livewire user and account settings pages.
- `routes/console.php`: custom Artisan commands.

The global `EnsureHttps` middleware follows proxy detection and redirects insecure requests when HTTPS enforcement is enabled. The web middleware group includes `SetLocale` and `SetSecurityHeaders`. `EnsureUserIsAdmin` implements the `admin` alias and returns 404 for guests and non-administrators. Individual routes may additionally require `auth`, `verified`, or `password.confirm`.

Cart, order, and administration changes are Livewire actions (`POST` requests); `GET` routes must not change data (the language switcher only stores a session preference). Before adding a route, review the existing names and verbs and preserve authorization.

## Controllers

Controllers in `app/Http/Controllers/` only handle requests that are not pages:

| Controller | Responsibility |
| --- | --- |
| `HealthController` | Liveness and readiness checks. |
| `LocalizationController` | Locale changes between `ca`, `es`, and `en`. |

Livewire components raise HTTP exceptions when authorization or state expectations fail. Order operations must verify both ownership and open state.

## Administration components

Full-page Livewire components in `app/Livewire/Admin/` with views in `resources/views/livewire/admin/`:

| Component | Responsibility |
| --- | --- |
| `ProductIndex`, `ProductForm` | Product search and filters, creation, editing, and image gallery uploads. |
| `SectionIndex`, `SectionForm` | Section list, creation, and editing. |
| `StoreIndex`, `StoreForm`, `StoreInventoryForm` | Store list, contact data, and inventory quantities. |
| `PendingOrders` | Confirmed orders awaiting collection. |
| `QueueStatus` | Queue sizes and failed jobs. |

All use `App\Livewire\Concerns\AuthorizesAdmin`. `App\Support\CatalogRules` holds the shared translation and image validation rules.

## Storefront components

Full-page Livewire components in `app/Livewire/Storefront/` with views in `resources/views/livewire/storefront/`:

| Component | Responsibility |
| --- | --- |
| `Catalog` | Home and dashboard catalog with search, section filter, sorting, and pagination. |
| `ProductDetail` | Gallery, store availability, and adding to the shopping list. |
| `Cart` | Auto-saving quantities and pickup store, and confirmation dialog. |
| `CartCount` | Shopping-list badge in the sidebar and bottom navigation. |
| `OrderHistory`, `OrderConfirmation` | Confirmed orders of the signed-in customer. |
| `Contact` | Contact form (it does not send messages yet). |

`App\Livewire\Concerns\ThrottlesActions` applies the per-user rate limits to mutating actions.

## Authentication components

Full-page components in `app/Livewire/Auth/` (`Login`, `Register`, `ForgotPassword`, `ResetPassword`, `ConfirmPassword`, `TwoFactorChallenge`, `VerifyEmail`) with views in `resources/views/livewire/auth/`. Their forms post to the Fortify routes without Livewire requests; `App\Livewire\Concerns\ShowsSessionErrors` copies the errors flashed by the redirect into the component.

## Application actions

`app/Actions/Cart/CartManager.php` owns cart add/update/confirm and order collection mutations. It centralizes transaction boundaries, user and catalog row locks, stock decrements, and retry behavior while components and controllers remain responsible for authorization, messages, and redirects. `app/Actions/Products/SaveProduct.php` creates and updates products (including inventory rows for new products), and `ProductImageManager.php` owns product gallery changes and the five-image limit.

## Models and database

Eloquent models are in `app/Models/` and represent store entities and pivots:

| Model | Main data and relationships |
| --- | --- |
| `User` | Users, administrator status, orders, and passkeys. |
| `Section` | Sections with three-language names/descriptions and visibility. |
| `Product` | Catalog data, price, visibility, images, stores, and orders. |
| `ProductImage` | Ordered gallery image with its original and resized file paths. |
| `Store` | Pickup town, address, phone, and email. |
| `Order` | Nullable user, pickup store, and `is_open` state. |
| `StoreInventory` | Product-store pivot containing inventory quantity. |
| `OrderLine` | Order-product pivot containing quantity and confirmed unit price. |
| `Passkey` | WebAuthn credential associated with a user. |

Application entities and pivots use UUIDv7 through `HasUuids`. Laravel-owned internal tables may use different identifier formats.

Files in `database/migrations/` define the schema, query indexes, identifier migrations, and the store schema rename. Historical migration filenames remain unchanged; see the [schema mapping](architecture.md#data-and-relationships) and [migration and upgrade notes](upgrading.md#store-schema-names). `DatabaseSeeder` creates demonstration data only when every table it checks is empty and wraps the load in a transaction; if it fails, it also removes the image files it wrote. `database/seeders/Demo/` holds the catalog data (`DemoCatalog`) and the GD illustration generator (`DemoIllustrator`). Feature tests replace the generator with `fakeDemoIllustrations()` from `tests/Pest.php`.

## Interface and assets

### Blade and Livewire views

- `resources/views/livewire/storefront/` contains the storefront pages.
- `resources/views/livewire/admin/` contains administration screens; shared admin tabs, translated fields, form actions, and notices are in `resources/views/components/admin/`.
- `resources/views/components/` contains reusable components such as language switching and passkeys. Shared storefront building blocks are `price`, `product-card`, `page-header`, `empty-state`, `pagination`, `toasts` (notifications raised with the `toast` browser event), and `bottom-navigation` (the fixed navigation shown below the `lg` breakpoint).
- `resources/views/livewire/auth/` contains the authentication screens and `resources/views/pages/` the Livewire account pages.
- `resources/views/layouts/` contains all application and authentication layouts, used as `<x-layouts::app>` and `<x-layouts::auth>`. The authentication layouts use the green storefront theme.
- `resources/views/errors/` contains custom error pages.

Livewire routes are registered in `routes/web.php` and `routes/settings.php`. Fortify authentication components are selected in `App\Providers\FortifyServiceProvider`.

### CSS and JavaScript

- `resources/css/app.css` is the primary Tailwind CSS entry.
- `resources/js/app.js` is the general frontend entry.
- `resources/js/passkeys.js` integrates the WebAuthn flow.
- `vite.config.js` registers CSS/JavaScript entries and the Laravel Vite plugin.

Application interface translations use English `file.key` identifiers in matching domain files under `lang/{ca,es,en}/`; add every new key in all three locales. Use Laravel placeholders and pluralization for variable text. Laravel's framework groups retain their required keys, but literal phrase lookups from the former JSON catalogs are no longer supported. Catalog text is stored in `name_ca`, `name_es`, `name_en`, `description_ca`, `description_es`, and `description_en`.

## Main flows

### Catalog and administration

1. The `Catalog` component loads visible sections and their visible products.
2. Its view selects the name and description for the active locale.
3. Administration routes pass through the `admin` middleware.
4. Admin Livewire components validate and persist changes.
5. Creating a product and associating every existing store with zero inventory is transactional. Hiding a product or section, or moving a product into a hidden section, removes affected open-cart lines.

Visibility filters the storefront catalog; direct access to a product detail is not an access restriction.

### Cart and orders

1. Purchase routes require authentication.
2. `ProductDetail::add` calls `CartManager`, which rejects hidden products, then reuses the first open order or creates a new one.
3. Lines are stored in `order_lines` with a quantity.
4. The `Cart` component validates ownership, pickup store, and quantities from 0 to 10 and saves changes automatically.
5. Confirmation prevents changes to another user's order, checks and decrements store inventory, snapshots server-side prices, and closes an open order with lines.

Open-cart totals use current product prices; confirmed totals use the saved line prices. Account deletion detaches retained orders before deleting the user. Open carts do not reserve inventory, and the application does not process payments.

### Authentication and passkeys

Fortify manages most authentication flows. Laravel Passkeys provides optional WebAuthn credentials. Settings routes are in `routes/settings.php`; Livewire views reuse the layout in `resources/views/pages/settings/` and shared components.

Passkey secrets and keys must not be committed to the repository. Production requires HTTPS and a stable `APP_KEY`.

## Tests and quality

`tests/Feature/` contains Pest feature tests. `tests/Unit/` contains unit tests, `tests/Security/` contains static security tests, and `tests/Fixtures/Security/` holds deliberately vulnerable code that those tests read as text.

`tests/Pest.php` and `tests/TestCase.php` configure the base context and `RefreshDatabase` for feature tests. `phpunit.xml` uses SQLite and in-memory services by default.

| Change | Starting tests |
| --- | --- |
| Catalog, administration, inventory, or cart | `tests/Feature/StoreEndpointsTest.php` |
| Authentication or 2FA | `tests/Feature/Auth/` and `tests/Feature/Settings/TwoFactorAuthenticationTest.php` |
| Profile, password, appearance, or passkeys | `tests/Feature/Settings/` |
| Locale or error pages | `tests/Feature/LocalizationTest.php`, `tests/Feature/ErrorPagesTest.php` |
| UUIDs or passkey migrations | `tests/Feature/UuidIdsTest.php`, `tests/Feature/PasskeyIdMigrationTest.php` |
| Store schema rename | `tests/Feature/StoreSchemaMigrationTest.php` |
| Formatting | `tests/Feature/FormattingTest.php` |

Commands and test selection are summarized in [validation.md](validation.md). GitHub Actions workflows and Docker stages are described in [ci.md](ci.md).

## Change conventions

- Check routes, middleware, and existing behavior before implementing a new feature.
- Maintain `ca`, `es`, and `en` translations.
- Write documentation and code comments in English.
- Use UUIDv7 for new application entities and pivots.
- Add ownership and authorization tests for protected orders or administration routes.
- Document migrations and rollback precautions, especially for irreversible identifier migrations.
- Update the [architecture guide](architecture.md) and [validation guide](validation.md) when flows or tests change.
- Never run migrations, seeders, or destructive commands against a shared or production database.
