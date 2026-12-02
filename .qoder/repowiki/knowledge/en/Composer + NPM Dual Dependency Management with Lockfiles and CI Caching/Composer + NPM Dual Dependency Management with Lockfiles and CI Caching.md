---
kind: dependency_management
name: Composer + NPM Dual Dependency Management with Lockfiles and CI Caching
category: dependency_management
scope:
    - '**'
source_files:
    - composer.json
    - composer.lock
    - package.json
    - package-lock.json
    - .npmrc
    - Dockerfile.prod
    - .github/workflows/ci-cd.yml
    - boost.json
---

## Approach

This Laravel project uses two independent package managers:

- **PHP dependencies** via Composer (`composer.json` + `composer.lock`).
- **Frontend assets** via NPM/Vite (`package.json` + `package-lock.json`).

There is no vendoring of PHP source code into the repo (no `vendor/` committed), and no private Composer registry or `GOPRIVATE`-style configuration — all packages are resolved from Packagist and the public npm registry.

## Key files

- `composer.json` — declares runtime and dev dependencies, autoload PSR-4 namespaces, Composer scripts, plugin allowlist, and stability settings.
- `composer.lock` — pinned dependency tree (committed to the repo).
- `package.json` — declares Vite/Tailwind devDependencies plus an optional `@laravel/multiplex` dependency.
- `package-lock.json` — pinned npm dependency tree (committed).
- `.npmrc` — sets `ignore-scripts=true` and `audit=true` for npm installs.
- `Dockerfile.prod` — multi-stage build that copies only `composer.json` + `composer.lock` into the Composer stage and `package*.json` into the Node stage, then copies built artifacts back into the runtime image.
- `.github/workflows/ci-cd.yml` — caches Composer's cache directory keyed on `composer.lock`, runs `npm ci`, and builds/pushes images to GHCR.
- `boost.json` — configures Laravel Boost (agent/skills); not a dependency manifest but part of the dev toolchain.

## Architecture and conventions

### PHP (Composer)

- Runtime dependencies live under `require`: `php ^8.3`, `laravel/framework ^13.17`, `filament/filament ^5.0`, `barryvdh/laravel-dompdf ^3.1`, `fibtegis/filament-infinite-scroll ^2.0`, `mrpunyapal/filament-infinite-select ^0.2`, `laravel/tinker ^3.0`.
- Dev-only tooling lives under `require-dev`: `fakerphp/faker`, `laravel/boost`, `laravel/pail`, `laravel/pao`, `laravel/pint`, `mockery/mockery`, `nunomaduro/collision`, `phpunit/phpunit ^12.5.12`.
- Autoloading is PSR-4: `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`; test namespace `Tests\` → `tests/` via `autoload-dev`.
- Stability is constrained by `minimum-stability: stable` and `prefer-stable: true` in `composer.json`.
- Plugin execution is whitelisted explicitly in `config.allow-plugins`: only `pestphp/pest-plugin` and `php-http/discovery` are allowed; all others are blocked by default.
- Composer scripts automate setup (`setup`, `dev`, `test`) and post-install hooks:
  - `post-autoload-dump` runs `artisan package:discover` and `artisan filament:upgrade`.
  - `post-update-cmd` publishes Laravel assets.
  - `pre-package-uninstall` delegates to Composer's script.

### Frontend (NPM/Vite)

- Only `devDependencies` are declared: `@tailwindcss/vite ^4.0.0`, `concurrently ^10.0.3`, `laravel-vite-plugin ^3.1`, `tailwindcss ^4.0.0`, `vite ^8.0.0`.
- `@laravel/multiplex ^0.4.1` is listed under `optionalDependencies` so its absence does not fail installation.
- Scripts expose `build` (`vite build`) and `dev` (`vite`).
- `.npmrc` enforces `ignore-scripts=true` globally and enables `audit=true`.

### Build & CI integration

- `Dockerfile.prod` separates concerns into three stages:
  1. `composer:2` — installs production-only deps (`--no-dev --no-scripts --optimize-autoloader --prefer-dist --ignore-platform-reqs`).
  2. `node:22-alpine` — runs `npm ci` then `npm run build`; needs vendor CSS/templates from the Composer stage to compile Filament theme assets.
  3. `php:8.4-fpm-alpine` — runtime image that copies compiled `public/build` and `vendor` from prior stages.
- The CI workflow (`ci-cd.yml`) caches Composer's cache directory using a key derived from `hashFiles('**/composer.lock')` and restores with a fallback prefix, ensuring reproducible installs across runners.
- CI runs `composer install --prefer-dist --no-interaction --no-progress`, `npm ci`, then `npm run build` before executing Pint and PHPUnit.
- Tests run against an in-memory SQLite database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) — no external DB dependency is required for the dependency layer.

## Conventions and constraints

- **Lockfiles are authoritative**: both `composer.lock` and `package-lock.json` are committed; CI uses `npm ci` (which requires a lockfile) and Composer resolves against `composer.lock`.
- **No vendored source**: `vendor/` is not tracked; it is produced at install/build time by Composer and copied into the Docker image.
- **Plugin allowlist is explicit**: Composer blocks any plugin not listed under `config.allow-plugins` unless explicitly permitted.
- **Stability policy**: `minimum-stability: stable` combined with `prefer-stable: true` prevents accidental resolution of pre-release packages.
- **Dev vs prod separation**: Composer splits `require` vs `require-dev`; the production Docker image passes `--no-dev` to Composer, so dev-only packages never reach the runtime image.
- **NPM scripts are ignored during install**: `.npmrc`'s `ignore-scripts=true` prevents arbitrary native binaries from running during `npm install` / `npm ci`.
- **CI caches by lockfile hash**: the Composer cache key includes `hashFiles('**/composer.lock')`, so a lockfile change invalidates the cache and forces a fresh resolve.