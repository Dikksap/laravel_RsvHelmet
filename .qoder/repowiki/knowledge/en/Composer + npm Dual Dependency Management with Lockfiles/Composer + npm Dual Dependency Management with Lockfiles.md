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
    - vite.config.js
---

## System Overview

This Laravel + Filament application uses two independent package managers:
- **PHP dependencies** via Composer (`composer.json` + `composer.lock`)
- **Frontend assets** via npm/Vite (`package.json` + `package-lock.json`)

There is no vendoring of PHP packages into the repository — Composer resolves and installs from Packagist at build time. Frontend assets are built by Vite and published to `public/build/`; there is also a small amount of pre-built Filament JS/CSS under `public/js/filament/`, `public/css/filament/`, and `public/fonts/filament/` that appear to be committed artifacts rather than source.

## Key Files

- `composer.json` — declares runtime (`require`) and dev (`require-dev`) dependencies, PSR-4 autoload mappings, Composer scripts, plugin allowlist, and stability settings.
- `composer.lock` — pinned lockfile for reproducible PHP dependency resolution.
- `package.json` — declares frontend devDependencies (Vite, Tailwind CSS v4, Laravel Vite plugin, concurrently) and an optional `@laravel/multiplex` dependency.
- `package-lock.json` — pinned lockfile for Node.js dependencies.
- `.npmrc` — sets `ignore-scripts=true` and `audit=true` globally for npm.
- `vite.config.js` — Vite build configuration referenced by the `build` / `dev` npm scripts.

## Architecture & Conventions

### PHP (Composer)

- **Stability policy**: `minimum-stability: stable` combined with `prefer-stable: true` in `composer.json` constrains all Composer resolutions to stable releases only.
- **Plugin allowlist**: Only `pestphp/pest-plugin` and `php-http/discovery` are explicitly allowed via `config.allow-plugins`. All other Composer plugins must be approved before installation (enforced by Composer's plugin security feature).
- **Autoloading**: PSR-4 maps `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`, and `Tests\` → `tests/` (autoload-dev).
- **Package discovery hooks**:
  - `post-autoload-dump` runs `artisan package:discover` and `artisan filament:upgrade` so Filament assets and service providers refresh after every `composer install/update`.
  - `post-update-cmd` publishes Laravel assets via `vendor:publish --tag=laravel-assets`.
  - `pre-package-uninstall` invokes Composer's built-in cleanup script.
- **Scripts**:
  - `setup` is a one-shot bootstrap: `composer install`, copy `.env.example` → `.env`, `key:generate`, `migrate --force`, then `npm install --ignore-scripts` and `npm run build`.
  - `dev` disables Composer process timeouts and delegates to `artisan dev`.
  - `test` clears config cache then runs `artisan test`.
- **Runtime deps** include `laravel/framework ^13.17`, `filament/filament ^5.0`, `barryvdh/laravel-dompdf ^3.1`, `fibtegis/filament-infinite-scroll ^2.0`, `mrpunyapal/filament-infinite-select ^0.2`, plus `laravel/tinker ^3.0`.
- **Dev deps** include `phpunit/phpunit ^12.5.12`, `mockery/mockery ^1.6`, `fakerphp/faker ^1.23`, `laravel/pint ^1.27`, `laravel/pail ^1.2.5`, `laravel/pao ^1.0.6`, `nunomaduro/collision ^8.6`, `laravel/boost ^2.10`.
- **PHP version constraint**: `php: ^8.3`.

### Frontend (npm/Vite)

- **Build toolchain**: Vite (`^8.0.0`) with the Laravel Vite plugin (`^3.1`). Tailwind CSS v4 (`^4.0.0`) configured via `@tailwindcss/vite`.
- **Scripts**: `npm run build` → `vite build`; `npm run dev` → `vite`.
- **Optional dependency**: `@laravel/multiplex ^0.4.1` declared under `optionalDependencies`, meaning it is not required for installation.
- **NPM behavior**: `.npmrc` enforces `ignore-scripts=true` (no native post-install scripts run during `npm install`) and `audit=true` (dependency vulnerability scanning enabled).

### Lockfiles

Both `composer.lock` and `package-lock.json` are present in the repository root, pinning exact transitive dependency versions for deterministic builds across environments.

### Private Registries

No private registry or custom repository is configured in either `composer.json` or `.npmrc`. All packages resolve from public registries (Packagist for PHP, npm registry for Node). There is no `GOPRIVATE` equivalent since this is not a Go project.

### CI Integration

The GitHub Actions workflow at `.github/workflows/ci-cd.yml` drives the build pipeline; it is expected to invoke Composer and npm steps consistent with the scripts defined above.