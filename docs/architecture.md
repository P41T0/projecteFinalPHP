# Architecture and application flows

This document describes the current implementation, not a specification of future features. Routes, controllers, models, and migrations are the source of truth.

## Requests and interface

`public/index.php` starts Laravel. `bootstrap/app.php` loads `routes/web.php` and `routes/console.php`, registers `/up`, and adds `SetLocale` to the web middleware group. Storefront pages (catalog, product, cart, order history and confirmation, contact) are full-page Livewire components in `app/Livewire/Storefront/`, routed with `Route::livewire`; administration routes call controllers that return Blade views. Account pages are Livewire components registered in `routes/settings.php`. Fortify registers the authentication routes and `app/Providers/FortifyServiceProvider.php` renders the components in `app/Livewire/Auth/` for them.

`/health/live` is a process-liveness endpoint. `/health/ready` verifies one database query and one cache read/write before returning success. Compose starts migration and queue-worker services separately from the application container. Before migrations start, the MySQL health check executes a query over TCP using the application database and credentials; the initialization-only socket server is not sufficient. Redis cache, session, and queue roles use logical Redis databases 1, 2, and 3 respectively.

Both local and production containers use Nginx in front of private PHP-FPM.
Locally Nginx terminates HTTPS with an automatically renewed self-signed
certificate, and redirects loopback HTTP to the canonical HTTPS origin.
Browsers do not trust this certificate by default. Local Nginx suppresses
HSTS because it would upgrade the nonstandard HTTP port to TLS on that same
port instead of allowing the redirect to the HTTPS port. Production continues to
require an external TLS-terminating reverse proxy. Every web response carries
a bounded `X-Request-ID`; production stderr logs can use Monolog JSON formatting.

The global `EnsureHttps` middleware runs after Laravel's trusted-proxy
middleware. When enabled, it redirects insecure requests to the HTTPS
`APP_URL` origin with status 308 and preserves the path and query. Docker
enables it in both configurations; non-Docker deployments can enable it with
`ENFORCE_HTTPS=true`. It does not trust forwarded headers from untrusted
proxies, and a misconfigured proxy can cause redirect loops. The initial HTTP
request is still unencrypted; enforcement does not replace TLS at the edge.

Redis uses a 512 MiB memory limit with `noeviction` so cache growth cannot
silently remove queued work or session keys. Administrators and inventory
pages use paginated collections instead of loading all catalog records.

The storefront cache miss uses a short distributed lock to reduce stampedes.
Catalog image URLs are resolved when the cache payload is built, and Blade
cards specify dimensions and asynchronous decoding. Request completion logs
contain the request ID, method, path, status, duration, and response size.
Database queries lasting at least 500 milliseconds emit a warning with SQL text
and connection name, but no query bindings or credentials.

Free opt-in Docker profiles provide RustFS S3-compatible storage, ClamAV
upload scanning, Jaeger/OpenTelemetry tracing, k6 load tests, and scheduled
MySQL snapshots. These services remain disabled by default and use no external
account or paid API.

Fortify and passkeys regenerate the session after authentication. Registration,
password-reset, and passkey routes use a per-IP or per-IP/email rate limiter.
The CSP blocks dynamic evaluation and unapproved inline scripts while retaining
nonce support and explicit image origins. Livewire uses its CSP-safe Alpine
build so interactive expressions work without allowing `unsafe-eval`. Signed
requests for secrets or images are provider decisions; no in-repository secret
or CDN credential is assumed.

Collection and account-deletion actions emit redacted audit log entries that
contain resource identifiers but not passwords, credentials, or personal form
data.

The interface uses Blade, Flux components, and Tailwind. Vite compiles the entry points declared in `vite.config.js`; `resources/js/passkeys.js` integrates the WebAuthn client. Instrument Sans is bundled locally with Fontsource, so fonts do not require a third-party origin or a CSP exception. Product and section views select text columns according to the active locale.

## Catalog and administration

The home page (`home`, `Catalog` component) shows the first 12 visible products of each visible section. Searching by name or description in the active language, filtering by section, or sorting switches to a paginated result list; the `q`, `section`, and `sort` query parameters keep the state shareable. Product detail is public and displays inventory by store at `GET /products/{product}` (`catalog.product`). Direct access to a product detail does not apply the visibility filter, so visibility is not an access restriction.

The home page caches visible section and product data as arrays under a versioned key for 60 seconds, preserving Laravel's default restriction on unserializing cached PHP objects. Creating or updating a product or section invalidates that cache. It does not contain inventory; order confirmation always checks and updates the authoritative MySQL inventory inside its transaction.

Administration routes in `routes/web.php` are full-page Livewire components behind the `admin` middleware. `EnsureUserIsAdmin` calls `User::isAdmin()` and returns 404 for both guests and non-administrators. It is also registered as Livewire persistent middleware, and every admin component repeats the check (`App\Livewire\Concerns\AuthorizesAdmin`), so update requests cannot bypass it. Administrators can create and edit products, sections, and stores, edit inventory quantities, mark orders as collected, and view the queue status. Deleting stores, products, or sections is not implemented.

Creating a store adds a zero-quantity inventory row for every product in the same transaction. The inventory form can filter products by name; quantities of filtered-out products are kept and saved together with the visible ones.

New products and sections are hidden by default. Hiding a product or section, or moving a product to a hidden section, removes the affected lines from all open carts within the same transaction. The edit forms warn administrators; confirmed orders remain unchanged, and making an item visible again does not restore removed lines. Creating a product and associating it with each existing store at zero inventory is transactional.

A product can have up to five images, stored in `product_images` and ordered by `position` (0 is the main image). `App\Actions\Products\ProductImageManager` applies removals, reordering, and new uploads while the product row is locked, and enforces the limit. Newly uploaded files are removed if the database transaction fails, and removed files are deleted after it commits, with cleanup failures logged. Uploads are limited to JPEG, PNG, GIF, or WebP, with a maximum size of 2 MiB and dimensions of 4096 × 4096 pixels each. The server checks the detected type and dimensions and attempts to decode every image with PHP GD, then stores the original file on Laravel's public disk under a generated name and content-derived extension. GIF animation is preserved, but these checks do not re-encode or sanitize image contents. Existing uploads are not revalidated. `GenerateProductImageVariant` creates WebP copies of up to 480 and 1024 pixels and records their paths; a rejected ClamAV scan removes the image and its copies.

Catalog cards use the small copy of the main image and the product page shows a thumbnail gallery of large copies, falling back to the original while a copy is queued and to a bundled placeholder when there is no image or its files are missing from the public disk. Once both copies exist, the main gallery image offers them with `srcset`, so phones download the small one. The first row of catalog cards and the main gallery image load with high priority; other images load lazily. The home page previews eight products per section. Available product images use `Storage::disk('public')->url()`, so their URLs follow `APP_URL` or the optional `PUBLIC_STORAGE_URL`. A local installation needs `php artisan storage:link`; the Docker image includes the link, and both Compose files store uploads in the `uploads` volume. See the [README](../README.md#running-with-docker) before replacing an older app container.

Both Nginx configurations gzip HTML, CSS, JavaScript, JSON, and SVG responses and cache the content-hashed files in `/build/assets/` for one year. HTML contains the CSRF token, so compression relies on the `SameSite=Lax` session cookie to limit [BREACH](https://www.breachattack.com/) attacks; disable HTML compression if the cookie policy is relaxed. A reverse proxy in front of Nginx should keep the `Vary: Accept-Encoding` header.

## Orders

Cart additions, updates, confirmation, and collection mutations are
coordinated by `app/Actions/Cart/CartManager.php`. Livewire components authorize
the request and translate its result into a redirect, notice, or validation
message. The
action retains MySQL row locking, stable lock order, transaction retries, exact
price snapshots, and inventory decrements in one domain boundary.

Purchase routes require authentication. Orders change only through Livewire actions (CSRF-protected `POST` requests to Livewire's update endpoint, rate limited per user); `GET` routes only display them.

| Route name | Method and URL | Action |
| --- | --- | --- |
| `cart.show` | `GET /cart` | Shows the open order, or an empty cart. Does not create an order. |
| `orders.show` | `GET /orders/{order}` | Shows a closed order; an open order redirects to the cart. |
| `orders.history` | `GET /orders` | Shows the signed-in customer's confirmed orders. |
| `admin.orders.pending` | `GET /dashboard/orders` | Shows confirmed orders awaiting collection to administrators, who can mark them as collected. |

Other route names are `home`, `catalog.product`, `contact`, `localization`, `dashboard`, `admin.queue` (`/dashboard/queue`), and `stores.*`, `products.*`, and `sections.*` for administration (`index`, `create`, `edit`, and `stores.details`). Contact is at `GET /contact`. Administration uses `/dashboard/stores`, `/dashboard/products`, and `/dashboard/sections`, with `/create` and `/{id}/edit` for applicable forms; `stores.edit` edits inventory and `/dashboard/stores/{store}/details` edits store contact data. All administration routes are `GET`; changes are Livewire actions, so the former `PUT` and `POST` endpoints and the JSON queue response no longer exist. The previous Catalan URLs are removed without redirects; update bookmarks and integrations before deployment.

The navigation includes a shopping list link with a line-count badge; guests are redirected to sign in. Adding from the product page (`ProductDetail::add`) shows a notification and updates the badge without leaving the page. `CartManager` reloads and locks the product and section and returns 404 if either is hidden. It finds the user's first open order, or creates one using the first store ordered by population name. It adds a product with quantity 1 if it is not already present; adding it again does not increase its quantity. Creating an order requires at least one store. Hiding a product or its section removes its lines from open carts, including carts belonging to other customers. Existing hidden lines were removed by an irreversible migration; see the [upgrade notes](upgrading.md#hidden-product-cart-cleanup).

The `Cart` component saves quantity and store changes automatically. Removing a line uses the saved store and discards invalid pending input. It checks order ownership, integer quantities from 0 to 10, and the existence of the store; `CartManager` rejects closed orders. Zero-quantity lines are removed. If lines were added or removed elsewhere (another tab, or a product being hidden), the component reloads the list and asks the customer to review it instead of saving or confirming.

Confirmation asks for explicit consent in a dialog and saves the shown values first. It checks ownership. Confirming closes an open order with products and redirects to the summary; an empty order stays open. Carts use current catalog prices, which administrators may change before confirmation. Confirmation locks the product rows and the selected store's inventory rows, verifies that each line is available, and decrements that inventory in the same transaction that stores server-side prices on the order lines and closes the order. An insufficient or missing inventory association leaves the order and all inventory unchanged and returns the user to the cart. Open carts do not reserve stock, so availability can change before confirmation. Later catalog changes do not affect confirmed totals. Prices have two decimal places and totals use BCMath. Existing confirmed orders migrated without historical prices instead use the catalog price at migration time.

Customers see only their own confirmed orders in their paginated history, with stored prices and collection status. Administrators can review paginated pending collections, including orders detached from deleted accounts, and mark a confirmed order as collected. Collection updates lock the order and are idempotent; open carts cannot be marked collected. The recorded list date is cart creation, not confirmation. When collection tracking was introduced, existing confirmed orders were marked pending; reconcile any orders collected before that change. See the [upgrade notes](upgrading.md#order-collection-tracking).

Cart writes and account deletion lock the user row; updates and confirmation reload and lock the order before changing it. Visibility updates lock affected catalog rows and open orders, and cart addition locks and rechecks the product and section. Deadlock retries cover competing lock orders; confirmation that commits first remains unchanged, while cleanup that commits first removes the lines before confirmation. The database prevents duplicate product lines within an order. These locks rely on the database's row-locking behavior; SQLite does not provide equivalent concurrency guarantees. The current flow does not implement payment or reserve stock while a cart is open; stock becomes unavailable to other orders when a confirmation succeeds.

## Data and relationships

| Table / model | Relationships and relevant data |
| --- | --- |
| `users` / `User` | A user has many `orders` records via `user_id`; `admin` controls administrative access. |
| `sections` / `Section` | A section has many products; it has names and descriptions in three languages and `is_visible`. |
| `products` / `Product` | Belongs to a section; has a price, `is_visible`, and relationships to images, stores, and orders. |
| `product_images` / `ProductImage` | Up to five ordered images of a product with their resized copies. |
| `stores` / `Store` | Pickup store with town and contact details. |
| `orders` / `Order` | Has a nullable `user_id` and a `store_id`; `is_open` indicates cart state and nullable `collected_at` records pickup. |
| `store_inventory` / `StoreInventory` | Product-store pivot with `quantity`. |
| `order_lines` / `OrderLine` | Product-order pivot with `quantity` and the confirmed `unit_price`; product and order form a unique pair. |
| `passkeys` / `Passkey` | WebAuthn credentials associated with users; the custom model is registered in `AppServiceProvider`. |

Application models and pivots use `HasUuids`; new keys are UUIDv7. Composite indexes cover `products(section_id, is_visible)` and `orders(user_id, is_open)`. Laravel's internal tables do not necessarily use the same key format.

The schema rename migration preserved existing records and foreign keys while replacing the original Catalan table and column names. Historical migration filenames remain unchanged so Laravel does not rerun them. Admin forms use English field names: `name_ca`, `name_es`, `name_en`, `description_ca`, `description_es`, `description_en`, `images`, `remove_images`, `image_positions`, `price`, `section_id`, `is_visible`, and `town`, `address`, `email`, and `phone` for stores. See the [upgrade notes](upgrading.md#store-schema-names) for the migration history and recovery precautions.

| Previous table | Current table |
| --- | --- |
| `seccio` | `sections` |
| `producte` | `products` |
| `botiga` | `stores` |
| `comanda` | `orders` |
| `estoc_botiga` | `store_inventory` |
| `linia_comanda` | `order_lines` |

| Current table | Previous columns to current columns |
| --- | --- |
| `sections`, `products` | `nom` to `name_ca`, `nom_es` to `name_es`, `nom_en` to `name_en`; `descripcio` to `description_ca`, `descripcio_es` to `description_es`, `descripcio_en` to `description_en` |
| `sections` | `mostra_sec` to `is_visible` |
| `products` | `preu_unitari` to `price`, `seccio_id` to `section_id`, `foto` to `image`, `mostra_prod` to `is_visible` |
| `stores` | `poblacio` to `town`, `adreca` to `address`, `correu` to `email`, `telefon` to `phone` |
| `orders` | `usuari_id` to `user_id`, `botiga_id` to `store_id`, `oberta` to `is_open` |
| `store_inventory` | `producte_id` to `product_id`, `botiga_id` to `store_id`, `quantitat` to `quantity` |
| `order_lines` | `producte_id` to `product_id`, `comanda_id` to `order_id`, `quantitat` to `quantity` |

Identifiers and timestamps retain their existing values. Existing database index and foreign-key constraint names may still contain the original names.

The identifier migrations converted legacy numeric passkey IDs and non-UUIDv7 IDs in the application tables above. The latter migration updated user references in orders and passkeys, section references in products, product and store references in inventory and orders, and order references in order lines. IDs already using UUIDv7 were left unchanged. Database sessions for users whose IDs changed were deleted; links, queued payloads, and references outside these tables were not rewritten.

For a migrated user with passkeys, the migration read the WebAuthn user handle from a stored credential and saved it as base64 in `users.passkey_user_handle`. The `User` model hides this column during serialization and uses the decoded handle for passkey authentication; users without a preserved handle use the package default. A missing or invalid credential handle stopped the migration. Identifier updates run in a transaction; SQLite defers foreign-key checks and MySQL temporarily disables them. See the [upgrade notes](upgrading.md#application-identifiers) for deployment and recovery precautions.

## Authentication and locale

Fortify enables registration, password reset, email verification, two-factor authentication, and passkeys in `config/fortify.php`. Account routes use `auth`, some use `verified`, and certain security settings use `password.confirm`. `User` does not currently implement `MustVerifyEmail`; do not assume that `verified` requires all users to verify their email without reviewing that contract.

Password sign-in reports the same localized username-or-password error for an unknown email and an incorrect password, including for accounts with two-factor authentication. Missing fields retain their required-field validation messages; login throttling remains separate.

Passkeys are optional and require HTTPS or localhost. `APP_URL` must match the origin and `APP_KEY` must remain stable. Fortify actions and shared validation are in `app/Actions/Fortify/` and `app/Concerns/`.

Email verification is enabled. New or changed email addresses must complete the
signed verification route before `verified` account routes can be used.
Password and two-factor changes regenerate the session ID. Passkey deletion
and account deletion also invalidate or rebind the authentication session.

Account deletion rechecks the password under a user-row lock, removes the user's database sessions, password-reset tokens and passkeys, detaches their orders, and deletes the user in one transaction. Other session drivers cannot authenticate the deleted user on a later request. Orders and their lines remain, as may data in backups, logs, and requests already in progress; this is not guaranteed legal anonymization. See the [upgrade notes](upgrading.md#order-prices-and-account-deletion).

`/lang/{locale}` accepts `ca`, `en`, and `es`, stores `locale` in the session, and redirects back only when the previous URL uses the same host; otherwise it redirects to the home page. `SetLocale` migrates the former `idioma` session key without overriding a newer `locale` value and applies the selected or configured locale to each web request. Errors raised by a matched web route use that locale; requests for unmatched URLs do not pass through the web middleware group and may use the configured default locale instead.

Application interface strings use English short keys such as `cart.confirm_order` in matching domain files under `lang/{ca,es,en}/`. Use placeholders and Laravel pluralization for complete messages containing variable values. The `auth`, `passwords`, `pagination`, and `validation` groups retain Laravel's framework keys. Phrase-based JSON catalogs were removed, so framework or package calls using literal phrases no longer receive those translations automatically. Catalog data uses `name_ca`, `name_es`, `name_en`, and corresponding description fields instead of interface translation files.

## Security

The application implements comprehensive security measures:

### Security Headers

`app/Http/Middleware/SetSecurityHeaders.php` applies critical HTTP security headers globally:
- `X-Content-Type-Options: nosniff` - Prevents MIME sniffing attacks
- `X-Frame-Options: SAMEORIGIN` - Prevents cross-origin framing
- `X-XSS-Protection: 1; mode=block` - Mitigates XSS attacks
- `Strict-Transport-Security: max-age=31536000` - Enforces HTTPS; sent only on HTTPS requests
- `Content-Security-Policy` - Prevents injection attacks; images are limited to the application and the public disk origin, and dynamic code evaluation is disabled
- `Referrer-Policy` - Controls referrer information

### Trusted Hosts

`bootstrap/app.php` enables Laravel's `trustHosts()` middleware: outside the `local` environment and tests, only the `APP_URL` host and its subdomains are accepted. Other `Host` headers receive HTTP 400, so `APP_URL` must be correct in production, and health checks must use an accepted host name. Behind a TLS-terminating proxy, set `TRUSTED_PROXIES` (read by `config/trustedproxy.php`) to the proxy addresses so Laravel detects HTTPS. No proxy is trusted by default.

### Mass Assignment Protection

All Eloquent models define `$fillable` to prevent unauthorized property assignment:
- `Product`, `Order`, `Store`, `Section`, `OrderLine`, `StoreInventory`

### Authorization

Administrative routes enforce authorization via `EnsureUserIsAdmin` middleware:
- The middleware returns 404 for guests and non-administrators and allows authenticated administrators
- Admin Livewire components repeat the administrator check on every request
- Order operations verify ownership before modification
- All data-modifying operations check permissions

### Input Validation

All user inputs are validated:
- Livewire components validate their own input (shared catalog rules are in `app/Support/CatalogRules.php`); storefront components also check order ownership
- Product and section creation requires validation
- Cart updates validate quantities (0-10 range) and store existence
- Product prices and store inventory quantities cannot exceed 1,000,000
- Order confirmation validates order state and ownership
- Cart mutation and order confirmation actions use per-user rate limits (`ThrottlesActions`)

### Database Security

- All database queries use parameterized binding to prevent SQL injection
- Models use Eloquent's ORM which handles parameter escaping
- Relationships are properly defined and type-hinted
- UUIDs prevent ID enumeration attacks

### Code Security Tests

`tests/Security/StaticAnalysisTest.php` scans production code with the checks below. One additional test verifies that the detectors flag the deliberately vulnerable fixture in `tests/Fixtures/Security/`, which is never autoloaded and is removed from the production image.

1. **No dangerous functions** - Detects eval, exec, system, unserialize, etc.
2. **No weak random functions** - Prevents use of mt_rand/rand for security
3. **No SQL injection patterns** - Finds string concatenation in queries
4. **Mass assignment protection** - Verifies $fillable/$guarded defined
5. **No unescaped output** - Checks for unescaped Blade output
6. **Authorization checks** - Validates admin/owner verification
7. **No sensitive data logging** - Prevents credentials in logs
8. **Input validation** - Ensures request validation used
9. **No hardcoded credentials** - Finds hardcoded secrets
10. **No path traversal** - Validates file operations
11. **CSRF protection** - Verifies form tokens
12. **Security headers** - Confirms headers configured
13. **Parameterized queries** - Checks for safe query binding

See the [Static Analysis Guide](static-analysis.md) for detailed test information.

### Code Formatting & Linting

The application uses two complementary formatters:

- **Pint** (PHP): Enforces Laravel coding standards
- **Prettier** (JavaScript/CSS): Maintains consistent frontend code style

Both tools are integrated into the test suite and can be run via:
```bash
composer test:format
```

See [Formatting Documentation](formatting.md) for configuration and usage details.
