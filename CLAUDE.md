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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
