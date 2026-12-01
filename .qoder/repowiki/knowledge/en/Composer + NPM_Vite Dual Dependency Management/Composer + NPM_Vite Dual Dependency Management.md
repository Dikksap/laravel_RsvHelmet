---
kind: dependency_management
name: Composer + NPM/Vite Dual Dependency Management
category: dependency_management
scope:
    - '**'
source_files:
    - composer.json
    - composer.lock
    - package.json
    - package-lock.json
    - .npmrc
    - .dockerignore
---

## Systems Used

This Laravel application manages dependencies through two independent package managers:

- **PHP**: Composer (`composer.json` + `composer.lock`) for PHP packages.
- **JavaScript**: npm (`package.json` + `package-lock.json`) with Vite as the build tool, Tailwind CSS v4, and the Laravel Vite plugin.

There is no vendoring of PHP sources into the repository — `vendor/` is excluded from Git via `.dockerignore`, so Composer resolves packages at install time. JavaScript `node_modules/` is also ignored.

## Key Files

- `composer.json` — declares runtime and dev dependencies, autoload mappings, scripts, and Composer config.
- `composer.lock` — pinned lockfile committed to the repo (enforces reproducible installs).
- `package.json` — declares Vite/Tailwind devDependencies and optional `@laravel/multiplex`.
- `package-lock.json` — npm lockfile committed to the repo.
- `.npmrc` — sets `ignore-scripts=true` and `audit=true` globally for npm installs.
- `.dockerignore` — excludes `vendor`, `node_modules`, `storage/*`, `.env`, logs, and test artifacts from container builds.

## Architecture and Conventions

### PHP (Composer)

- **Version pinning**: All dependencies use caret ranges (`^x.y`) against a stable minimum; `minimum-stability: stable` and `prefer-stable: true` are set in `composer.json`.
- **Lockfile**: `composer.lock` is committed, so CI and production rely on exact resolved versions rather than re-resolving from Packagist.
- **Autoloading**: PSR-4 maps `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`; `Tests\` → `tests/` under `autoload-dev`.
- **Scripts**:
  - `setup` runs `composer install`, copies `.env.example`, generates the app key, runs migrations, then `npm install --ignore-scripts` and `npm run build`.
  - `post-autoload-dump` triggers `artisan package:discover` and `artisan filament:upgrade`.
  - `post-update-cmd` publishes Laravel assets via `vendor:publish`.
  - `pre-package-uninstall` invokes `Illuminate\Foundation\ComposerScripts::prePackageUninstall`.
- **Plugin allowlist**: Only `pestphp/pest-plugin` and `php-http/discovery` are explicitly allowed in `config.allow-plugins`; all others are blocked by default (Composer 2.5+ behavior).
- **Optimization**: `optimize-autoloader: true` and `preferred-install: dist` are configured.
- **Packages**: Runtime deps include `filament/filament ^5.0`, `laravel/framework ^13.17`, `barryvdh/laravel-dompdf ^3.1`, plus two Filament community extensions (`fibtegis/filament-infinite-scroll`, `mrpunyapal/filament-infinite-select`). Dev deps include Pint, Pail, Pao, Mockery, Collision, Faker, PHPUnit 12, and Laravel Boost.

### JavaScript (npm + Vite)

- **Dev-only stack**: All JS dependencies are declared under `devDependencies` — Vite, Tailwind CSS v4, `@tailwindcss/vite`, `laravel-vite-plugin`, and `concurrently`. No runtime JS packages are shipped to production beyond what Vite bundles.
- **Optional dependency**: `@laravel/multiplex ^0.4.1` is listed under `optionalDependencies`, so its absence does not fail installation.
- **NPM policy**: `.npmrc` enforces `ignore-scripts=true` (no native postinstall hooks) and `audit=true` (security audit on every install).
- **Lockfile**: `package-lock.json` is committed alongside `package.json`.

### Docker / CI Integration

- `.dockerignore` excludes `vendor`, `node_modules`, `storage/logs`, `storage/framework/*`, `storage/app/*`, `.env*`, and `*.log` from container images — dependencies are installed inside the image build rather than copied from the host.
- The root `Dockerfile` and `Dockerfile.prod` (along with `docker-compose.yml` / `docker-compose.prod.yml`) drive the build pipeline that runs `composer install` and `npm ci` during image construction.

## Rules Enforced by Configuration

1. **PHP dependency versions must resolve within the caret-ranged constraints in `composer.json`** — enforced by Composer using the committed `composer.lock`.
2. **No arbitrary Composer plugins may run** — only `pestphp/pest-plugin` and `php-http/discovery` are whitelisted in `composer.json` `config.allow-plugins`; any other plugin will be rejected unless added there.
3. **PHP minimum version is 8.3** — enforced by the `"php": "^8.3"` constraint in `composer.json`.
4. **JS native scripts are disabled** — enforced by `ignore-scripts=true` in `.npmrc`.
5. **Security auditing is enabled for npm** — enforced by `audit=true` in `.npmrc`.
6. **`vendor/` and `node_modules/` must not be committed or included in containers** — enforced by `.dockerignore` entries for both directories.
7. **Stable releases only** — `minimum-stability: stable` and `prefer-stable: true` in `composer.json` prevent unstable/pre-release packages from being selected.