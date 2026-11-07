# Shop: Order Management System

## Stack
- Laravel 13, PHP 8.5+, Filament 5
- Livewire starter kit, Pest
- SQLite (MySQL optional)

## Conventions
- Money: decimal(10,2), never float
- Order status is a PHP enum
- Every model gets a factory
- Filament 5 APIs only (Schemas, Filament\Actions)
- Admin prices use money('PHP')
- Customers are User records. Never add a customers table.
- An order’s total is calculated from its items in the Order model.


## Don’t
- Edit migrations that already ran
- Touch Fortify/auth files unless asked
- Add packages without asking
- refresh database in test; use in-memory SQLite instead

## Commands
- Dev: composer run dev
- Tests: php artisan test
- Reset: php artisan migrate:fresh --seed
- Format: vendor/bin/pint

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

`AGENTS.md` holds the Laravel Boost guidelines (Pest, Pint, Artisan `make:` commands, Boost MCP tools, skills). Follow it in addition to this file.

## Commands

- `composer setup` — install, create `.env`, generate key, migrate, build assets.
- `composer dev` — runs `php artisan dev` (the site is served by Laravel Herd at `shop.test`; don't start a server).
- `npm run build` / `npm run dev` — Vite frontend (the scripts call `vp`, i.e. Vite+). Run a build if you hit "Unable to locate file in Vite manifest".
- `composer test` — full CI chain: `config:clear`, Pint check, PHPStan, then `php artisan test`.
- `php artisan test --compact tests/Feature/ProductPageTest.php` — single file; add `--filter=name` for a single test. Tests use Pest 5 with in-memory SQLite.
- `vendor/bin/pint --dirty --format agent` — format changed PHP (run before finishing). `composer types:check` runs PHPStan/Larastan at level 7 over `app`, `config`, `database`, `routes`.

## Architecture

Laravel 13 / PHP 8.3+ app (a shop) with two separate front ends sharing the same Eloquent models:

- **Admin back office: Filament 5** at `/admin` (`app/Providers/Filament/AdminPanelProvider.php`). Resources live in `app/Filament/Resources/{Categories,Products,Orders}`, each split into `Pages/`, `Schemas/` (form and infolist classes), `Tables/` and optional `RelationManagers/`. Add new resources in this layout. Admin login has app-based MFA and email verification enabled.
- **Storefront and account area: Livewire 4 + Flux UI + Tailwind 4**, built from the Livewire starter kit.
  - Routes in `routes/web.php` and `routes/settings.php` use `Route::livewire('...', 'pages::name')`.
  - Page components are single-file Livewire components in `resources/views/pages/⚡*.blade.php` (the `⚡` prefix is part of the filename). Examples: `⚡products`, `⚡product-show`, `pages/settings/⚡*`.
  - Auth uses Laravel Fortify (`app/Actions/Fortify`, `FortifyServiceProvider`) with passkeys and two-factor. Auth views are in `resources/views/pages/auth`.
  - Layouts are in `resources/views/layouts` (`app`, `auth`, each with variants). Shared Blade components, such as `product-card`, are in `resources/views/components`.

### Domain model

`Category` → `Product` → `OrderItem` ← `Order` ← `User`. `Order::recalculateTotals()` recomputes `subtotal` and `total` from the `line_total` sum of its items. Money fields are cast to `decimal:2`.

- Models declare mass assignment with the `#[Fillable([...])]` attribute and query scopes with `#[Scope]` (Laravel 13 style). Follow this instead of `$fillable` or `scopeX` methods.
- `Product::availability` is derived, not stored: `is_available` toggle → stock level (`LOW_STOCK_THRESHOLD = 5`) → `ProductAvailability` enum. The `withAvailability` scope mirrors the same rules in SQL, so change both together.
- `OrderStatus` implements Filament's `HasLabel` and `HasColor`. `ProductAvailability` provides Flux-oriented `label()` and `color()` and `isPurchasable()`.

### Tests

`tests/Feature` covers the storefront pages, the Filament resources (`ProductResourceTest`, `OrderResourceTest`), model behavior (`OrderTest`) and the starter-kit Auth and Settings flows.
