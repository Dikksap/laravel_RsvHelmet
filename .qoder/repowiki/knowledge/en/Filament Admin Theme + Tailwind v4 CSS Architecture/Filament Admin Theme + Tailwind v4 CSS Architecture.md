---
kind: frontend_style
name: Filament Admin Theme + Tailwind v4 CSS Architecture
category: frontend_style
scope:
    - '**'
source_files:
    - resources/css/filament/admin/theme.css
    - resources/css/app.css
    - vite.config.js
    - package.json
    - app/Providers/Filament/AdminPanelProvider.php
    - resources/views/filament/partials/auth-brand-panel.blade.php
    - resources/views/filament/partials/auth-lockup.blade.php
---

## Approach

The application is a Laravel admin panel built on **Filament** (v3) and uses **Tailwind CSS v4** (`@tailwindcss/vite` plugin, `tailwindcss: ^4.0.0`) for the public-facing assets. The Filament admin UI is not styled with Tailwind utility classes — instead it is customized by importing Filament's compiled theme CSS and overriding its internal component classes (`.fi-*`).

Two separate CSS entry points are used:
- `resources/css/app.css` — Tailwind v4 source for Blade views / Livewire components.
- `resources/css/filament/admin/theme.css` — Filament admin theme overrides.

Both are registered as Vite inputs in `vite.config.js` alongside `resources/js/app.js`, so the build pipeline produces three bundles.

## Key Files

- `resources/css/filament/admin/theme.css` — ~738 lines of Filament theme overrides (sidebar, topbar, tables, auth pages).
- `resources/css/app.css` — Tailwind v4 entry; declares `@source` directives for Blade views and pagination views.
- `vite.config.js` — Vite config registering both CSS entries and the `laravel-vite-plugin/fonts` Bunny font loader for `Instrument Sans` (weights 400/500/600).
- `package.json` — Declares `tailwindcss: ^4.0.0`, `@tailwindcss/vite: ^4.0.0`, `vite: ^8.0.0`, `laravel-vite-plugin: ^3.1`.
- `app/Providers/Filament/AdminPanelProvider.php` — Registers the Filament admin panel (theme file path is referenced from here).
- `resources/views/filament/partials/auth-brand-panel.blade.php` and `auth-lockup.blade.php` — Blade partials that compose the branded login page layout referenced by the CSS selectors `.rsv-auth-brand`, `.rsv-auth-lockup-card`, etc.
- `public/build/` and `public/css/filament/filament/app.css` — Compiled output (CSS is served from `public/css/filament/filament/app.css` after build).

## Architecture & Conventions

### Filament theme overrides
`theme.css` begins with:
```
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@source '../../../../app/Filament/**/*';
@source '../../../../resources/views/filament/**/*';
```
The `@import` pulls in Filament's base styles; the two `@source` directives tell Tailwind to scan Filament's own class names (e.g. `.fi-sidebar`, `.fi-ta-table`) so they can be targeted by overrides.

Overrides target Filament's internal class names directly rather than using Filament's design-token variables. Examples observed:
- Sidebar: `.fi-sidebar`, `.fi-sidebar-header`, `.fi-sidebar-nav`, `.fi-sidebar-group-label`, `.fi-sidebar-item-btn`, `.fi-active` state.
- Topbar: `.fi-topbar`, `.fi-user-menu-trigger`, `.fi-icon-btn`.
- Tables: `.fi-ta-ctn`, `.fi-ta-table`, `.fi-ta-text`, `.fi-ta-actions`, `.fi-selected`, `.fi-ta-content-ctn`.
- Auth/simple layout: `.fi-simple-layout`, `.fi-simple-main`, `.fi-simple-page-content`, `.fi-simple-header-heading`.

### Design tokens (observed palette)
There is no centralized token file. Colors are hard-coded as hex values throughout `theme.css`. The recurring palette is:
- Primary accent: amber/gold family — `#f59e0b`, `#fbbf24`, `#fcd34d`, `#d97706`, `#b45309`.
- Dark surfaces: slate/navy — `#111827`, `#0f172a`, `#0b1220`, `#16202f`.
- Neutral text: `#94a3b8`, `#cbd5e1`, `#64748b`, `#334155`, `#0f172a`, `#f8fafc`, `#e2e8f0`.
- Borders/shadows use `rgb(15 23 42 / ...)` and `rgb(255 255 255 / ...)` alpha syntax.

Typography is defined only in `app.css` via Tailwind's `@theme` block:
```
--font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji';
```
Font weights 400/500/600 are loaded through the Bunny CDN via `laravel-vite-plugin/fonts`.

### Responsive strategy
Responsive behavior is expressed with standard CSS media queries inside `theme.css`:
- `@media (min-width: 1024px)` switches the auth simple layout into a two-column grid and reveals the `.rsv-auth-brand` side panel.
- `@media (hover: hover)` gates hover-only table row highlights.
No Tailwind responsive prefixes are used in `theme.css` because it targets Filament's pre-built class names.

### Dark mode
Dark-mode variants are applied via the `.dark` selector prefix (e.g. `.dark .fi-sidebar`, `.dark .fi-ta-table > thead > tr > th`). This assumes the `<html>` element receives the `dark` class at runtime (Filament's default behavior).

### Public Blade views
Public-facing Blade templates under `resources/views/` (e.g. `deliveries/document.blade.php`, `item-requests/document.blade.php`, `pdf/*.blade.php`, `layouts/public.blade.php`) are scanned by Tailwind via the `@source '../views'` directive in `app.css`, allowing them to use Tailwind utility classes directly.

## Conventions & Constraints

- Filament admin styling is done exclusively by overriding Filament's internal `.fi-*` class selectors in `resources/css/filament/admin/theme.css`; there is no custom Filament theme configuration via PHP arrays in this codebase.
- The active Filament state is indicated by an amber left border on the active sidebar item: `.fi-sidebar-item.fi-active > .fi-sidebar-item-btn { box-shadow: inset 3px 0 0 #f59e0b; }` — this is the visual anchor for navigation state across all resources.
- Table headers are consistently uppercase, small, and sticky: `text-transform: uppercase; letter-spacing: 0.06em; position: sticky; top: 0; z-index: 2;` (applied to `.fi-ta-table > thead > tr > th`).
- All color values in `theme.css` are literal hex or `rgb(... / alpha)` literals — no CSS custom properties are defined for colors, spacing, or typography beyond what Filament provides.
- The only Tailwind `@theme` customization is the `--font-sans` declaration in `resources/css/app.css`; no custom color/utility extensions are declared.
- Fonts are loaded via `laravel-vite-plugin/fonts` Bunny integration for `Instrument Sans` at weights `[400, 500, 600]`; no other fonts are referenced.
- The Vite dev server runs on port `5174` with `strictPort: true` and ignores `storage/framework/views/**` from watching.
- Build outputs are emitted to `public/build/` and the compiled Filament stylesheet is served from `public/css/filament/filament/app.css`.