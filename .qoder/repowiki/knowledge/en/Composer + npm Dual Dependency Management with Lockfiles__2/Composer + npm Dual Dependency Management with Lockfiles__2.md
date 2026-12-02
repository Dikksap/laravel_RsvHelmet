---
kind: dependency_management
name: Composer + npm Dual Dependency Management with Lockfiles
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
---

## Systems Used

The repository manages dependencies through two independent package managers:

- **PHP/Composer** — declared in `composer.json`, locked by `composer.lock`.
- **Node.js/npm** — declared in `package.json`, locked by `package-lock.json` (lockfileVersion 3).

Both lockfiles are committed to the repository, so installs are deterministic across environments. There is no vendoring of PHP packages into a `vendor/` directory in the repo tree; Composer's default install target (`vendor/`) is excluded from version control via `.gitignore`. Similarly, `node_modules/` is not committed.

## Key Files

- `composer.json` — declares runtime and dev dependencies, autoload PSR-4 mappings, Composer scripts, and plugin allow-list.
- `composer.lock` — pinned dependency graph (11800 lines), content-hash `02042101433a20d75b2309f83aa20ccd`.
- `package.json` — Node devDependencies and optionalDependencies.
- `package-lock.json` — npm v3 lockfile for deterministic JS installs.
- `.npmrc` — global npm configuration.
- `.github/workflows/ci-cd.yml` — CI steps that install both dependency sets and cache them.

## Architecture and Conventions

### PHP / Composer

- Runtime dependencies (`require`): `php ^8.3`, `laravel/framework ^13.17`, `filament/filament ^5.0`, `barryvdh/laravel-dompdf ^3.1`, `fibtegis/filament-infinite-scroll ^2.0`, `mrpunyapal/filament-infinite-select ^0.2`, `laravel/tinker ^3.0`.
- Dev dependencies (`require-dev`): `fakerphp/faker ^1.23`, `laravel/boost ^2.10`, `laravel/pail ^1.2.5`, `laravel/pao ^1.0.6`, `laravel/pint ^1.27`, `mockery/mockery ^1.6`, `nunomaduro/collision ^8.6`, `phpunit/phpunit ^12.5.12`.
- Autoloading: PSR-4 maps `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`, and `Tests\` → `tests/` under `autoload-dev`.
- Stability policy: `minimum-stability: stable` and `prefer-stable: true` — only stable releases are resolved unless explicitly overridden.
- Plugin allow-list: `allow-plugins` permits `pestphp/pest-plugin` and `php-http/discovery`; all other plugins must be explicitly approved.
- Composer scripts:
  - `setup` runs `composer install`, copies `.env.example`, generates key, migrates, then `npm install --ignore-scripts` and `npm run build`.
  - `post-autoload-dump` runs `Illuminate\Foundation\ComposerScripts::postAutoloadDump`, `artisan package:discover`, and `artisan filament:upgrade`.
  - `post-update-cmd` publishes Laravel assets via `artisan vendor:publish --tag=laravel-assets --force`.
  - `post-root-package-install` and `post-create-project-cmd` seed environment and database.
  - `pre-package-uninstall` runs `Illuminate\Foundation\ComposerScripts::prePackageUninstall`.
- Config: `optimize-autoloader: true`, `preferred-install: dist`, `sort-packages: true`.

### Node / npm

- DevDependencies: `@tailwindcss/vite ^4.0.0`, `concurrently ^10.0.3`, `laravel-vite-plugin ^3.1`, `tailwindcss ^4.0.0`, `vite ^8.0.0`.
- OptionalDependency: `@laravel/multiplex ^0.4.1` (macOS/Linux only, requires Node >= 22.13.0).
- Scripts: `build` → `vite build`, `dev` → `vite`.
- `.npmrc`: `ignore-scripts=true` and `audit=true`.

### CI Integration

`.github/workflows/ci-cd.yml` performs:
- PHP 8.4 setup, Node 22 setup with npm cache.
- Composer cache keyed on `hashFiles('**/composer.lock')`.
- `composer install --prefer-dist --no-interaction --no-progress`.
- `npm ci` followed by `npm run build`.
- `vendor/bin/pint --test` for code style.
- `php artisan test --compact` using SQLite in-memory DB.

## Conventions and Constraints

- **Lockfiles are authoritative**: Both `composer.lock` and `package-lock.json` are committed and used as the source of truth for reproducible installs (CI keys caches off `composer.lock`; `npm ci` enforces exact versions from `package-lock.json`).
- **Stable-only resolution**: `minimum-stability: stable` + `prefer-stable: true` in `composer.json` constrains Composer to stable releases.
- **Plugin allow-list enforced**: `config.allow-plugins` restricts which Composer plugins may run without explicit approval.
- **Post-install hooks keep artifacts in sync**: `post-autoload-dump` discovers packages and upgrades Filament; `post-update-cmd` republishes Laravel assets.
- **NPM scripts disabled globally**: `.npmrc` sets `ignore-scripts=true`, preventing arbitrary post-install scripts from running during `npm install`.
- **Audit enabled**: `.npmrc` sets `audit=true`, enabling vulnerability scanning on `npm install`.
- **No private registries configured**: No `repositories` entry in `composer.json` and no registry overrides in `.npmrc`; both resolve against Packagist and the public npm registry respectively.
- **Docker builds consume both manifests**: `Dockerfile.prod` and `docker-compose.prod.yml` rely on `composer.json`/`composer.lock` and `package.json`/`package-lock.json` being present at build time.