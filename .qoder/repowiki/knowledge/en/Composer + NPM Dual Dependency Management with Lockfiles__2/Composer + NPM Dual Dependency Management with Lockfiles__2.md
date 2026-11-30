---
kind: dependency_management
name: Composer + NPM Dual Dependency Management with Lockfiles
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

## Systems Used

This Laravel/Filament application manages dependencies through two independent package managers:

- **PHP**: Composer (`composer.json` + `composer.lock`) for PHP packages.
- **JavaScript/Build tools**: npm (`package.json` + `package-lock.json`) for Vite, Tailwind CSS, and related tooling.

There is no vendoring of third-party PHP code into the repository — all packages are resolved from Packagist at install time. Frontend assets (e.g., Filament's compiled JS/CSS) are published to `public/js/filament/`, `public/css/filament/`, and `public/fonts/filament/` as part of the build/publish pipeline rather than being committed as source.

## Key Files

- `composer.json` — PHP dependency manifest, scripts, autoload config, and Composer plugin policy.
- `composer.lock` — pinned lockfile committed to version control.
- `package.json` — Node.js dependency manifest (devDependencies only; runtime JS is provided by the Laravel/Vite stack).
- `package-lock.json` — pinned lockfile committed to version control.
- `.npmrc` — npm configuration enforcing `ignore-scripts=true` and `audit=true`.
- `vite.config.js` — Vite build configuration used by both manifests.
- `Dockerfile` / `Dockerfile.prod` — Docker images that run `composer install` and `npm ci` during image builds.

## Architecture & Conventions

### PHP Dependencies (Composer)

- **Version pinning via caret ranges**: All dependencies use `^` constraints (e.g., `laravel/framework ^13.17`, `filament/filament ^5.0`, `phpunit/phpunit ^12.5.12`), allowing compatible minor/patch updates while locking major versions.
- **Lockfile committed**: `composer.lock` is tracked in git, ensuring deterministic installs across environments.
- **PHP version gate**: `"php": "^8.3"` enforces the minimum PHP version at install time.
- **Autoloading**: PSR-4 namespaces map `App\` → `app/`, `Database\Factories\` → `database/factories/`, `Database\Seeders\` → `database/seeders/`, and `Tests\` → `tests/` (autoload-dev).
- **Plugin allowlist**: The `config.allow-plugins` section explicitly permits only `pestphp/pest-plugin` and `php-http/discovery`; any other Composer plugin must be added there before it can run.
- **Stability policy**: `minimum-stability: stable` combined with `prefer-stable: true` prevents accidental installation of dev/unstable releases.
- **Package sorting**: `sort-packages: true` keeps `composer.json` entries alphabetically ordered.
- **Distribution preference**: `preferred-install: dist` tells Composer to prefer pre-built archives over source clones.
- **Laravel integration hooks**:
  - `post-autoload-dump` runs `artisan package:discover` and `artisan filament:upgrade` so Filament assets are refreshed after every `composer update`.
  - `post-update-cmd` runs `artisan vendor:publish --tag=laravel-assets --force` to keep public assets in sync.
  - `pre-package-uninstall` delegates to `Illuminate\Foundation\ComposerScripts::prePackageUninstall`.
- **Bootstrapping scripts**:
  - `setup` — full bootstrap: install deps, copy `.env.example`, generate key, migrate, then `npm install --ignore-scripts` and `npm run build`.
  - `dev` — starts `artisan dev` with process timeout disabled.
  - `test` — clears config cache then runs `artisan test`.

### JavaScript Dependencies (npm)

- **Dev-only dependencies**: All packages under `devDependencies` (`@tailwindcss/vite`, `concurrently`, `laravel-vite-plugin`, `tailwindcss`, `vite`). There are no runtime JS dependencies declared here; the app relies on Laravel's built-in frontend stack plus Filament's published assets.
- **Optional dependency**: `@laravel/multiplex` is declared under `optionalDependencies`, meaning its absence does not block installation.
- **Lockfile committed**: `package-lock.json` is tracked in git for reproducible builds.
- **npm security posture** (`.npmrc`):
  - `ignore-scripts=true` — blocks arbitrary postinstall/preinstall scripts from third-party packages.
  - `audit=true` — enables automatic vulnerability auditing on install.
- **Vite scripts**: `build` (`vite build`) and `dev` (`vite`) are the only entry points.

### Private Registries

No private registry or custom repository is configured in either `composer.json` or `.npmrc`. All packages resolve from the default Packagist and npm registries.

### Containerized Builds

The Dockerfiles invoke `composer install` and `npm ci` (or equivalent) during image construction, relying on the committed lockfiles to produce identical artifacts across environments.

## Constraints & Rules

1. **Composer plugins require explicit approval** — enforced by `composer.json` `config.allow-plugins`; any new plugin must be added to the allowlist or installation will fail.
2. **Only stable releases are allowed** — enforced by `minimum-stability: stable` + `prefer-stable: true` in `composer.json`.
3. **PHP ≥ 8.3 is required** — enforced by the `php` constraint in `composer.json`.
4. **Dependency trees must be deterministic** — both `composer.lock` and `package-lock.json` are committed, so CI and production builds should use `composer install` and `npm ci` respectively.
5. **Third-party npm scripts are blocked** — enforced by `ignore-scripts=true` in `.npmrc`.
6. **npm audit runs automatically** — enforced by `audit=true` in `.npmrc`.
7. **Filament assets are auto-updated** — `post-autoload-dump` triggers `artisan filament:upgrade`, so adding/updating Filament packages automatically refreshes their published assets.