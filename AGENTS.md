# Agent guide

## Context

This repository contains an electronics store with a catalog, pickup orders, and inventory administration. It uses PHP 8.5+, Laravel 13, Livewire 4, Fortify, Flux UI, Tailwind CSS 4, and Vite Plus. The frontend package manager is pnpm 12.31.0; supported Node versions are listed in `package.json`. Do not bypass the 24-hour dependency release cooldown.

Before changing the project, read the [README](README.md) for setup and deployment and the [architecture guide](docs/architecture.md) for existing flows and limitations. The [validation guide](docs/validation.md) maps changes to relevant tests.

For the internal directory map and request flow, read [docs/project-structure.md](docs/project-structure.md).

## Repository map

| Path | Responsibility |
| --- | --- |
| `routes/web.php` | Catalog, cart, language, and administration routes. |
| `routes/settings.php` | Livewire account settings pages. Fortify registers authentication routes. |
| `app/Http/Controllers/` | HTTP logic for the catalog, orders, stores, products, and sections. |
| `app/Http/Requests/` | Validation and authorization for store administration and cart input. |
| `app/Http/Middleware/` | Session locale and administrator checks; registered in `bootstrap/app.php`. |
| `app/Models/` | Eloquent models, relationships, and UUID pivot models. |
| `app/Actions/Fortify/`, `app/Concerns/`, `app/Providers/` | Registration, passwords, shared validation, and Fortify and passkey configuration. |
| `resources/views/` | Blade storefront and administration views; reusable components and Livewire pages in `components/` and `pages/`. |
| `resources/css/`, `resources/js/`, `vite.config.js` | Frontend assets, including passkey integration. |
| `lang/` | Interface and Laravel translations for `ca`, `es`, and `en`. |
| `database/migrations/`, `database/seeders/` | Schema, indexes, and demonstration data. |
| `tests/Feature/`, `tests/Unit/` | Pest tests; feature tests use `RefreshDatabase`. |
| `tests/Security/`, `tests/Fixtures/Security/` | Static security checks and the vulnerable fixture they read; never move that code into `app/`. |
| `Dockerfile`, `compose.yaml`, `compose.prod.yaml`, `.github/workflows/` | Containers (development and production) and CI automation. |
| `scripts/` | Local static-analysis helper scripts. |

## Change guidelines

- Follow existing Laravel, Blade, and Livewire conventions. Check actual route names and methods before adding routes; some existing routes use `PUT` to create. Routes that change data must not use `GET`.
- New application entity and pivot identifiers are UUIDv7. Do not assume numeric identifiers; Laravel's internal tables may use other formats.
- Preserve `admin` authorization, order ownership checks, and validation of associated items. Add authorization and input tests when changing these flows.
- Hidden products and products in hidden sections must not remain in open carts; visibility updates and cart writes must preserve confirmed orders and coordinate their database locks. The existing-cart cleanup migration is irreversible.
- Maintain `ca`, `es`, and `en`: add interface translations as English `file.key` identifiers in the corresponding PHP files, using placeholders and `trans_choice()` where appropriate. Do not rely on removed JSON phrase catalogs; catalog names and descriptions use separate language columns.
- Do not mistake existing behavior for an ideal business rule: consult the [architecture guide](docs/architecture.md), especially before changing the cart, inventory, or prices.
- Do not edit `vendor/`, `node_modules/`, generated files, or `.env` as part of an ordinary change. Do not publish keys or credentials.
- Add focused tests for changed behavior, run the relevant [validation](docs/validation.md), and update related documentation.
- Write all internal documentation, Markdown files, and code comments in English. Preserve Catalan, Spanish, and English only for user-facing application translations and intentionally localized fixture content.
- Explain what each code change does in the pull request description or a review comment. Add or update concise English code comments where the behavior or its rationale needs clarification; avoid comments that merely repeat obvious code.
- Follow the branch and pull request naming conventions in [CONTRIBUTING.md](CONTRIBUTING.md).

## Execution precautions

- `composer setup` generates an application key and runs migrations. Do not run it against an existing environment without checking the consequences. Changing `APP_KEY` affects encrypted data and passkeys.
- Docker Compose runs migrations and the local demonstration seeder in dedicated startup services before application containers and queue workers start. The seeder creates demonstration data only when all tables it checks are empty; it is not production initialization.
- Run tests and migration or rollback experiments only against disposable test databases, never shared or production data. Consult the README warnings before upgrading MySQL or migrating passkeys.
