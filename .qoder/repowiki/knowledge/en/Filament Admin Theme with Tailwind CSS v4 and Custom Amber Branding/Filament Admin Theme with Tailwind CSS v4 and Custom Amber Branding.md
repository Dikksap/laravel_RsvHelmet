---
kind: frontend_style
name: Filament Admin Theme with Tailwind CSS v4 and Custom Amber Branding
category: frontend_style
scope:
    - '**'
source_files:
    - resources/css/app.css
    - resources/css/filament/admin/theme.css
    - app/Providers/Filament/AdminPanelProvider.php
    - vite.config.js
    - package.json
    - resources/views/filament/partials/auth-brand-panel.blade.php
    - resources/views/filament/partials/auth-lockup.blade.php
---

## System Overview

The frontend styling of this Laravel + Filament admin application is built on **Tailwind CSS v4** (via `@tailwindcss/vite` plugin) and a custom **Filament panel theme**. There is no SCSS, Sass, or CSS-in-JS; all styles are plain CSS files compiled by Vite.

### Core Stack
- **Tailwind CSS v4** (`tailwindcss: ^4.0.0`, `@tailwindcss/vite: ^4.0.0`) — configured through the new `@import 'tailwindcss'` syntax in `resources/css/app.css`.
- **Vite** (`vite: ^8.0.0`) as the asset pipeline, with `laravel-vite-plugin` and `bunny` font loader.
- **Filament Panel** — the entire UI is a Filament admin panel (`app/Providers/Filament/AdminPanelProvider.php`), with its own theme entry point.
- **Blade views** under `resources/views/filament/**` for custom page layouts and partials.

### Key Files
- `resources/css/app.css` — Tailwind v4 entry, declares the `Instrument Sans` font via `@theme { --font-sans: ... }`, and registers `@source` paths for Blade views and pagination templates.
- `resources/css/filament/admin/theme.css` — the Filament theme override file (~738 lines). It imports the base Filament theme via `@import '../../../../vendor/filament/filament/resources/css/theme.css'` and then overrides component classes prefixed with `.fi-*` (sidebar, topbar, tables, auth layout).
- `app/Providers/Filament/AdminPanelProvider.php` — registers the theme via `->viteTheme('resources/css/filament/admin/theme.css')`, sets the primary color to `Color::Amber`, configures navigation groups, render hooks, and SPA mode.
- `vite.config.js` — builds three inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, and `resources/js/app.js`; loads `Instrument Sans` weights 400/500/600 via Bunny Fonts.
- `resources/views/filament/partials/auth-brand-panel.blade.php` and `auth-lockup.blade.php` — Blade partials injected into the login/reset pages via `PanelsRenderHook::SIMPLE_LAYOUT_START` and `PanelsRenderHook::SIMPLE_PAGE_START`.

### Architecture & Conventions

1. **Two-layer CSS approach.**
   - `app.css` provides the app-wide Tailwind theme (font family only).
   - `filament/admin/theme.css` is dedicated entirely to overriding Filament's generated class names (`.fi-sidebar`, `.fi-topbar`, `.fi-ta-table`, `.fi-simple-layout`, etc.). The file uses `@source` directives so Tailwind can purge unused rules from Filament's generated classes.

2. **Dark-mode support throughout.**
   Almost every rule in `theme.css` has a matching `.dark .fi-*` variant. Colors switch between light palettes (`#f8fafc`, `#e2e8f0`, `#64748b`) and dark palettes (`#111827`, `#0f172a`, `#94a3b8`). This is not driven by a design-token system — colors are hardcoded hex values.

3. **Brand palette centered on amber/gold.**
   The accent color `#f59e0b` / `#fbbf24` / `#fcd34d` (Tailwind's amber scale) is used consistently:
   - Active sidebar item left border: `inset 3px 0 0 #f59e0b`
   - Active sidebar icon/text: `#fbbf24` / `#fcd34d`
   - Auth card gradient: `linear-gradient(140deg, #fcd34d 0%, #f59e0b 55%, #d97706 100%)`
   - Auth card top-bar: `linear-gradient(90deg, #fbbf24 0%, #f59e0b 50%, #fbbf24 100%)`
   - Selected table row background: `rgb(245 158 11 / 0.06)`
   The Filament panel primary color is also set to `Color::Amber` in `AdminPanelProvider.php`.

4. **Typography.**
   - Font family: `Instrument Sans` (loaded dynamically via Bunny Fonts at weights 400, 500, 600).
   - Sidebar labels use uppercase + letter-spacing (`letter-spacing: 0.08em`, `text-transform: uppercase`).
   - Table headers are sticky, uppercase, small caps-style (`font-size: 0.6875rem`, `font-weight: 600`, `letter-spacing: 0.06em`).

5. **Custom auth branding overlay.**
   The login/reset pages get a split-screen brand panel (visible at `min-width: 1024px`) that shows the RSV logo mark, product name, feature list, and footer. It is composed of Blade partials (`auth-brand-panel.blade.php`, `auth-lockup.blade.php`) and styled with custom `.rsv-auth-*` classes in `theme.css`. The panel uses layered radial gradients and a subtle dot-grid mask.

6. **Table styling conventions.**
   Tables receive rounded corners, soft shadows, sticky headers, compact row padding, hover highlights, and a thin custom scrollbar. The first data column is visually anchored with bolder text. Sorted column headers turn amber (`#b45309` light / `#fbbf24` dark).

7. **Responsive strategy.**
   Breakpoints are applied via standard CSS `@media (min-width: 1024px)` queries rather than Tailwind utilities — notably for the auth split layout and the brand panel. No other responsive breakpoints appear in the style files.

8. **No design tokens / CSS variables beyond what Filament exposes.**
   The project does not define its own CSS custom properties for colors, spacing, or typography. All values are literal hex/rgb strings. The only Tailwind token customization is `--font-sans` in `app.css`.

### Conventions Observed
- Filament component overrides always target the auto-generated `.fi-*` class selectors (e.g., `.fi-sidebar`, `.fi-topbar`, `.fi-ta-table`, `.fi-simple-layout`).
- Dark-mode variants are written alongside each rule using the `.dark` prefix selector.
- Brand-related classes are scoped under the `.rsv-auth-*` namespace to avoid colliding with Filament's `.fi-*` classes.
- Navigation group labels in the panel are grouped under Indonesian headings (`Gudang`, `Permintaan Barang`, `Pengiriman`, `Produksi`, `Integrasi Eksternal`, `Data Master`).
- The build pipeline treats the Filament theme as a separate Vite input, keeping it isolated from the app's Tailwind layer.