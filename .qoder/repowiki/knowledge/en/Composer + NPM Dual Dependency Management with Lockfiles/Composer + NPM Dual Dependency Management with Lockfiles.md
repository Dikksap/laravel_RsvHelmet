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
    - .gitignore
    - .dockerignore
---

## Systems Used

This Laravel + Filament application manages dependencies through two independent package managers:

- **PHP**: Composer (`composer.json` + `composer.lock`) for PHP packages.
- **JavaScript/Build**: npm (`package.json` + `package-lock.json`) for frontend tooling (Vite, Tailwind CSS 4, Laravel Vite plugin).

There is no vendoring of PHP sources into the repo — both `vendor/` and `node_modules/` are gitignored. Build artifacts under `public/build`, `public/js/filament`, `public/css/filament`, and `public/fonts/filament` are also ignored; they are regenerated at deploy time.

## Key Files

- `composer.json` — declares runtime (`require`) and dev (`require-dev`) dependencies, PSR-4 autoload mappings, Composer scripts, and stability configuration.
- `composer.lock` — pinned lockfile committed to the repository.
- `package.json` — declares build-time JS dependencies and optional deps.
- `package-lock.json` — pinned lockfile committed to the repository.
- `.npmrc` — sets `ignore-scripts=true` and `audit=true` globally for npm installs.
- `.gitignore` — excludes `vendor/`, `node_modules/`, and generated public assets.
- `.dockerignore` — mirrors the exclusion of `vendor/` and `node_modules/` in container builds.

## Architecture and Conventions

### PHP Dependencies (`composer.json`)

- Runtime dependencies include `laravel/framework ^13.17`, `filament/filament ^5.0`, `barryvdh/laravel-dompdf ^3.1`, plus two custom Filament extensions: `fibtegis/filament-infinite-scroll ^2.0` and `mrpunyapal/filament-infinite-select ^0.2`.
- Dev-only tooling includes `phpunit/phpunit ^12.5.12`, `mockery/mockery ^1.6`, `fakerphp/faker ^1.23`, `laravel/pint ^1.27`, `laravel/pail ^1.2.5`, `laravel/pao ^1.0.6`, and `laravel/boost ^2.10`.
- PHP version is constrained to `^8.3`.
- Stability policy: `minimum-stability: stable` with `prefer-stable: true` — only stable releases are accepted by default.
- Autoloading follows PSR-4: `App\`, `Database\Factories\`, `Database\Seeders\`, and `Tests\` (dev).
- Composer scripts automate lifecycle tasks:
  - `setup`: runs `composer install`, copies `.env.example`, generates app key, runs migrations, then `npm install --ignore-scripts` and `npm run build`.
  - `post-autoload-dump`: discovers packages and runs `filament:upgrade`.
  - `post-update-cmd`: republishes Laravel assets.
  - `post-root-package-install` / `post-create-project-cmd`: seed environment file, SQLite DB, and run migrations.
  - `pre-package-uninstall`: calls `Illuminate\Foundation\ComposerScripts::prePackageUninstall`.
- Plugin allowlist in `config.allow-plugins` explicitly permits only `pestphp/pest-plugin` and `php-http/discovery` — all other Composer plugins require explicit approval.
- `optimize-autoloader: true` and `preferred-install: dist` are set.
- No private repositories or authentication tokens are configured in `composer.json`; dependencies resolve from Packagist.

### JavaScript Dependencies (`package.json`)

- Only build/dev dependencies are declared: `vite ^8.0.0`, `tailwindcss ^4.0.0`, `@tailwindcss/vite ^4.0.0`, `laravel-vite-plugin ^3.1`, `concurrently ^10.0.3`.
- `@laravel/multiplex ^0.4.1` is declared as an `optionalDependency`.
- Scripts expose `build` (Vite production build) and `dev` (Vite dev server).
- The project is marked `private: true` and uses ESM (`type: module`).

### Lockfiles and Reproducibility

Both `composer.lock` and `package-lock.json` are committed to the repository, pinning exact transitive dependency versions for reproducible builds across environments.

### Private Registries / Authentication

No private registry is configured. There is no `repositories` section in `composer.json`, no `COMPOSER_AUTH` usage, and no `.npmrc` registry override beyond the defaults. All packages come from public registries (Packagist and the npm registry).

### CI Integration

The GitHub Actions workflow (`github/workflows/ci-cd.yml`) drives the dependency installation flow via the Composer `setup` script, which chains PHP and npm dependency resolution together.

## Conventions and Constraints

- **Lockfiles are committed**: `composer.lock` and `package-lock.json` are part of the repository, ensuring deterministic installs.
- **Runtime vs. dev separation**: PHP dependencies are split between `require` and `require-dev`; JS dependencies are exclusively under `devDependencies` (no runtime JS). This is enforced by Composer/npm semantics.
- **Plugin security**: Composer's `allow-plugins` config restricts execution to only `pestphp/pest-plugin` and `php-http/discovery`; any new Composer plugin must be explicitly whitelisted here.
- **Stability gate**: `minimum-stability: stable` combined with `prefer-stable: true` prevents accidental installation of pre-release packages.
- **Generated artifacts are ignored**: `vendor/`, `node_modules/`, `public/build`, `public/js/filament`, `public/css/filament`, `public/fonts/filament`, and `public/hot` are excluded from version control via `.gitignore`.
- **npm audit enabled**: `.npmrc` sets `audit=true`, so `npm install` will report known vulnerabilities.
- **Post-install hooks**: Package discovery and Filament asset publishing are wired into Composer's `post-autoload-dump` and `post-update-cmd` hooks, so adding/removing packages triggers automatic asset refresh.