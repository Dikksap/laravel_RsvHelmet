---
kind: dependency_management
name: Composer + NPM Dual Dependency Management with Lockfiles and Multi-Stage Docker Builds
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
---

## Approach

The project uses two independent package managers for its PHP and frontend layers:

- **PHP dependencies** are managed via **Composer** (`composer.json` + `composer.lock`).
- **Node.js / Vite dependencies** are managed via **npm** (`package.json` + `package-lock.json`).

There is no vendoring of Composer packages into the repository — `vendor/` is not committed. Frontend assets (Vite build output) are committed under `public/build/`, while source JS/CSS lives in `resources/js` and `resources/css`. Filament's prebuilt CSS/JS/fonts are also committed under `public/vendor/filament/` and `public/fonts/filament/` as static assets.

## Key Files

- `composer.json` — declares PHP runtime deps (`laravel/framework ^13.17`, `filament/filament ^5.0`, `barryvdh/laravel-dompdf ^3.1`, `fibtegis/filament-infinite-scroll ^2.0`, `mrpunyapal/filament-infinite-select ^0.2`) and dev deps (`phpunit ^12.5.12`, `mockery/mockery ^1.6`, `fakerphp/faker ^1.23`, `laravel/pint ^1.27`, `laravel/boost ^2.10`, `laravel/pail ^1.2.5`, `laravel/pao ^1.0.6`, `nunomaduro/collision ^8.6`).
- `composer.lock` — pinned lockfile used by CI and production builds.
- `package.json` — declares Vite/Tailwind devDependencies and an optional `@laravel/multiplex` dependency.
- `package-lock.json` — npm lockfile.
- `.npmrc` — sets `ignore-scripts=true` and `audit=true` globally for npm installs.
- `Dockerfile.prod` — multi-stage build that installs both dependency sets deterministically.
- `.github/workflows/ci-cd.yml` — CI pipeline that caches Composer/npm artifacts and runs tests against a locked dependency set.

## Architecture & Conventions

### Composer conventions

- `minimum-stability: stable` with `prefer-stable: true` — only stable releases are accepted; pre-releases are excluded unless explicitly required.
- `sort-packages: true` — Composer entries are kept alphabetically sorted.
- `optimize-autoloader: true` — autoloader optimization is enabled.
- `preferred-install: dist` — Composer prefers installing from distribution archives rather than cloning repos.
- `allow-plugins` is whitelisted to only `pestphp/pest-plugin` and `php-http/discovery`; all other Composer plugins must be explicitly allowed.
- Custom scripts orchestrate setup: `setup` runs `composer install`, copies `.env.example`, generates the app key, runs migrations, then `npm install --ignore-scripts` and `npm run build`.
- `post-autoload-dump` runs `artisan package:discover` and `artisan filament:upgrade` so Filament assets stay in sync after Composer updates.
- `post-update-cmd` re-publishes Laravel assets via `vendor:publish`.
- `pre-package-uninstall` hooks into Composer's uninstall flow via `Illuminate\Foundation\ComposerScripts::prePackageUninstall`.

### npm conventions

- `type: module` — ESM-only Node project.
- `private: true` — not published to npm.
- `scripts.build` delegates to `vite build`; `scripts.dev` to `vite`.
- `.npmrc` enforces `ignore-scripts=true` (no native postinstall scripts run during install) and enables `audit=true` for vulnerability scanning.
- CI uses `npm ci` (clean install from lockfile) rather than `npm install`, ensuring reproducible installs.

### Docker & CI integration

- `Dockerfile.prod` uses three stages:
  1. `composer:2` stage installs PHP deps with `--no-dev --no-scripts --prefer-dist --optimize-autoloader --ignore-platform-reqs` and copies `vendor/` into the final image.
  2. `node:22-alpine` stage runs `npm ci` and `npm run build`, producing compiled assets under `public/build/`.
  3. Final `php:8.4-fpm-alpine` runtime stage copies `vendor/` and `public/build/` from prior stages — no network access or package manager execution at runtime.
- The CI workflow (`ci-cd.yml`) caches Composer's cache directory keyed on `hashFiles('**/composer.lock')` and caches npm via `actions/setup-node`'s built-in cache.
- Tests run against SQLite in-memory (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), avoiding external service dependencies.
- Build-and-push publishes images to GHCR (`ghcr.io/dikksap/laravel_rsvhelmet`) with `latest`, short SHA, and tag-based tags.

### Private registries

No private Composer registry or npm registry is configured in this repository. All dependencies resolve from Packagist and the public npm registry. No `COMPOSER_AUTH`, `COMPOSER_REPO_PACKAGIST`, `.npmrc` registry overrides, or `GOPRIVATE`-style variables are present.

## Constraints Observed

- PHP version is constrained to `^8.3` in `composer.json` and the CI/Docker images use PHP 8.4 — the runtime is newer than the minimum declared constraint.
- Only stable Composer versions are accepted (`minimum-stability: stable`, `prefer-stable: true`).
- Composer plugin execution is restricted to an explicit allowlist in `config.allow-plugins`.
- Frontend builds are deterministic: CI and Docker both use lockfiles (`package-lock.json`, `composer.lock`) and `npm ci` / `composer install --prefer-dist`.
- Native npm scripts are disabled globally via `.npmrc` (`ignore-scripts=true`).
- Production Docker images do not execute any package manager at runtime — all dependencies are baked in during the build stages.