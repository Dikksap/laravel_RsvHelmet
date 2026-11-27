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
    - .github/workflows/ci-cd.yml
    - Dockerfile
---

## Approach

The project uses two independent package managers:

- **PHP dependencies** via Composer (`composer.json` + `composer.lock`).
- **Frontend assets** via npm (`package.json` + `package-lock.json`) managed by Vite.

There is no vendoring of PHP packages into the repository — Composer resolves from Packagist (no private registry or `repositories` entries in `composer.json`). Frontend assets are built into `public/build/` and `public/js/filament/`, but the source `node_modules` are not committed.

## Key Files

- `composer.json` — declares runtime and dev dependencies, autoload PSR-4 mappings, Composer scripts, and plugin allowlist.
- `composer.lock` — pinned lockfile for reproducible installs.
- `package.json` — declares Vite/Tailwind build tooling as `devDependencies` plus an `optionalDependency` (`@laravel/multiplex`).
- `package-lock.json` — npm lockfile.
- `.npmrc` — sets `ignore-scripts=true` and `audit=true` globally for npm.
- `.github/workflows/ci-cd.yml` — orchestrates dependency installation in CI.
- `Dockerfile` / `Dockerfile.prod` — container images that install both Composer and npm deps at build time.

## Conventions Observed

### PHP (Composer)

- Runtime vs. development split: production-only packages live under `require` (e.g. `filament/filament`, `barryvdh/laravel-dompdf`, `laravel/framework ^13.17`), while testing/tooling packages live under `require-dev` (phpunit, mockery, faker, laravel/pint).
- PHP version constraint is pinned to `^8.3` in `composer.json`; CI runs on PHP 8.4.
- `minimum-stability: stable` and `prefer-stable: true` prevent unstable releases from being resolved unless explicitly allowed.
- `config.sort-packages: true` keeps `composer.json` alphabetically ordered.
- `config.preferred-install: dist` prefers pre-built archives over source checks.
- Plugin execution is whitelisted via `config.allow-plugins`: only `pestphp/pest-plugin` and `php-http/discovery` are permitted; all other Composer plugins must be explicitly approved before use.
- Autoloading follows PSR-4: `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`, `Tests\` → `tests/`.
- Composer scripts automate lifecycle tasks:
  - `setup` runs `composer install`, copies `.env.example`, generates key, migrates DB, then installs npm and builds assets.
  - `post-autoload-dump` runs Laravel's script discovery and `artisan filament:upgrade` so Filament assets stay in sync.
  - `post-update-cmd` republishes vendor assets via `vendor:publish --tag=laravel-assets`.
  - `pre-package-uninstall` runs Laravel's cleanup script.

### Frontend (npm/Vite)

- The project is marked `"private": true` and `"type": "module"`.
- Only build-time tooling is declared as `devDependencies`: Vite 8, Tailwind CSS 4, `@tailwindcss/vite`, `laravel-vite-plugin`, and `concurrently`. No runtime frontend libraries are listed here — Filament ships its own JS/CSS assets published by Composer.
- `@laravel/multiplex` is declared as an `optionalDependency`, meaning it can be installed without failing if unavailable.
- `.npmrc` enforces `ignore-scripts=true` (prevents arbitrary code execution during `npm ci`/`npm install`) and `audit=true` (enables security auditing).
- CI uses `npm ci` (strict, lockfile-driven install) rather than `npm install`.

### CI/CD Integration

- `.github/workflows/ci-cd.yml` caches Composer's dependency directory using `actions/cache` keyed on `composer.lock` hash, and caches npm via `actions/setup-node`'s built-in cache.
- The test job runs `composer install --prefer-dist --no-interaction --no-progress`, then `npm ci && npm run build`, then `vendor/bin/pint --test` (code style check), then `php artisan test` against an in-memory SQLite database.
- The build-and-push job publishes Docker images to GHCR (`ghcr.io/dikksap/laravel_rsvhelmet`) tagged with `latest` (on master), short SHA, and git tags.
- Deployment SSHes into a remote server and runs `docker compose pull` + `up -d`, followed by `config:cache`, `route:cache`, and `view:cache`.

### Containerization

- `Dockerfile` is a minimal PHP 8.4 CLI image that copies the Composer binary from a `composer:2` multi-stage build and serves via `php artisan serve`.
- Production builds use `Dockerfile.prod` (referenced by the workflow) and `docker-compose.prod.yml`.

## Rules Enforced

1. **Lockfiles are mandatory**: CI uses `npm ci` (fails if `package-lock.json` drifts) and keys Composer cache on `composer.lock` hash.
2. **Only whitelisted Composer plugins may execute**: any new plugin requires adding it to `config.allow-plugins` in `composer.json`.
3. **NPM scripts are disabled globally**: `.npmrc` sets `ignore-scripts=true`, preventing postinstall hooks from running automatically.
4. **Stable-only resolution**: `minimum-stability: stable` combined with `prefer-stable: true` blocks beta/dev packages unless explicitly overridden.
5. **Package lists are sorted**: `config.sort-packages: true` enforces alphabetical ordering in `composer.json`.