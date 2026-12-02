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
    - Dockerfile
    - .github/workflows/ci-cd.yml
---

## Systems Used

The project uses two independent package managers:

- **PHP dependencies** — Composer (`composer.json` + `composer.lock`).
- **Frontend/Node dependencies** — NPM (`package.json` + `package-lock.json`).

There is no vendoring of PHP packages into the repo; Composer's `vendor/` directory is generated at build time. Frontend assets are compiled via Vite and committed under `public/build/`.

## Key Files

- `composer.json` — declares runtime (`require`) and development (`require-dev`) dependencies, autoload PSR-4 mappings, Composer scripts, and plugin allow-list.
- `composer.lock` — pinned dependency tree (committed to version control).
- `package.json` — declares Node devDependencies (`vite`, `tailwindcss`, `@tailwindcss/vite`, `laravel-vite-plugin`, `concurrently`) and one optional dependency (`@laravel/multiplex`).
- `package-lock.json` — pinned Node dependency tree (committed).
- `.npmrc` — global NPM settings: `ignore-scripts=true`, `audit=true`.
- `Dockerfile.prod` — multi-stage Docker build that installs Composer deps in a dedicated stage and NPM deps in a separate stage.
- `.github/workflows/ci-cd.yml` — CI pipeline that caches both Composer and NPM dependency directories.

## Architecture & Conventions

### PHP / Composer

- `minimum-stability: stable` and `prefer-stable: true` pin all versions to stable releases only.
- `config.sort-packages: true` keeps `composer.json` entries alphabetically sorted.
- `config.preferred-install: dist` prefers tarball distributions over git clones for faster installs.
- `config.optimize-autoloader: true` enables classmap optimization.
- `allow-plugins` explicitly whitelists `pestphp/pest-plugin` and `php-http/discovery`; any other Composer plugin must be added there before it can run.
- Autoload is PSR-4 mapped from `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`, and `Tests\` → `tests/` (autoload-dev).
- Composer scripts provide a `setup` workflow (`composer install` → copy `.env.example` → `key:generate` → `migrate --force` → `npm install --ignore-scripts` → `npm run build`), a `dev` script wrapping `artisan dev`, and a `test` script that clears config then runs PHPUnit.
- `post-autoload-dump` runs Laravel's package discovery plus `filament:upgrade` so Filament assets stay in sync after updates.
- `post-update-cmd` re-publishes Laravel assets on every `composer update`.
- Runtime dependencies include Laravel 13, Filament 5, barryvdh/laravel-dompdf, and two Filament community extensions (`fibtegis/filament-infinite-scroll`, `mrpunyapal/filament-infinite-select`).
- Dev-only tooling includes Laravel Pint (code style), Pail, Pao, Mockery, Collision, Faker, and PHPUnit 12.

### Node / NPM

- `type: module` makes ESM the default module system.
- All third-party packages live under `devDependencies`; there are no runtime Node dependencies because Vite compiles everything down to static assets shipped by PHP.
- `optionalDependencies` lists `@laravel/multiplex` — it is installed if available but its absence does not fail the install.
- `.npmrc` sets `ignore-scripts=true` globally (prevents arbitrary postinstall scripts) and `audit=true` (enables vulnerability scanning).
- The CI uses `npm ci` (strict, lockfile-only install) rather than `npm install`.

### Docker Build Strategy

`Dockerfile.prod` uses three stages:

1. `composer-builder` (based on `composer:2`) — copies only `composer.json` and `composer.lock`, runs `composer install --no-dev --no-scripts --prefer-dist --optimize-autoloader --ignore-platform-reqs`. This isolates PHP vendor artifacts from source code.
2. `frontend-builder` (based on `node:22-alpine`) — copies `package*.json`, runs `npm ci`, then copies the already-built `vendor/` from stage 1 (Filament theme needs vendor CSS/views) and builds assets via `npm run build`.
3. `production` (based on `php:8.4-fpm-alpine`) — installs OS packages (nginx, supervisor, mysql-client, GD/intl/zip/etc.), copies application source, then `COPY --from=composer-builder /app/vendor ./vendor` and `COPY --from=frontend-builder /app/public/build ./public/build`.

The non-production `Dockerfile` is a minimal CLI image used for local `php artisan serve`.

### CI/CD Integration

`.github/workflows/ci-cd.yml` defines three jobs:

- `test` — runs on push/PR/tag; sets up PHP 8.4 and Node 22; caches Composer's cache directory keyed by `composer.lock` hash; runs `composer install --prefer-dist --no-interaction --no-progress`; runs `npm ci && npm run build`; checks style with `vendor/bin/pint --test`; runs PHPUnit against an in-memory SQLite database.
- `build-and-push` — builds the multi-stage image using `docker/build-push-action@v6` with GitHub Actions cache (`cache-from: type=gha`, `cache-to: type=gha,mode=max`) and pushes tagged images to GHCR (`ghcr.io/dikksap/laravel_rsvhelmet`).
- `deploy` — SSH-deploys to a remote server on `refs/heads/master` only, pulling the image from GHCR and running `artisan config:cache | route:cache | view:cache`.

## Conventions & Constraints

- **Lockfiles are committed**: both `composer.lock` and `package-lock.json` are part of the repository, ensuring reproducible installs across environments.
- **Stable-only resolution**: `minimum-stability: stable` combined with `prefer-stable: true` prevents Composer from resolving pre-release packages unless explicitly requested.
- **Plugin allow-list enforced**: Composer will refuse to run unlisted plugins; new plugins require an entry in `config.allow-plugins`.
- **NPM scripts disabled globally**: `.npmrc` `ignore-scripts=true` blocks `postinstall` hooks across the entire workspace.
- **CI uses deterministic installs**: Composer uses `--prefer-dist --no-interaction --no-progress`; NPM uses `npm ci` (fails if `package-lock.json` drifts from `package.json`).
- **Composer cache is keyed by lockfile hash** in CI (`hashFiles('**/composer.lock')`), so cache invalidation happens automatically when dependencies change.
- **No private registries or mirrors configured**: neither `composer.json` nor `.npmrc` declare custom repositories or registries; both resolve from Packagist and the public npm registry respectively.
- **Runtime vs. build-time separation**: production Docker image excludes dev dependencies (`composer install --no-dev`) and only ships compiled frontend assets under `public/build/`.