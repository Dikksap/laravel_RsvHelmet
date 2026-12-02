---
kind: frontend_style
name: Filament Admin Theme with Tailwind v4 and Custom CSS Overrides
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
    - resources/views/filament/partials/brand-logo.blade.php
---

## Approach

The frontend is a Filament admin panel (Laravel + Filament) styled primarily through two layers:

1. **Tailwind CSS v4** for the public-facing Blade views (`resources/css/app.css`), built via Vite.
2. **Custom CSS overrides** targeting Filament's internal component classes, applied through `resources/css/filament/admin/theme.css`, which imports the framework's base theme and then redefines sidebar, topbar, tables, auth pages, and brand assets.

There is no Tailwind config file — Tailwind v4 is configured in-code via `@theme` blocks inside `app.css` and via the Vite plugin.

## Key Files

- `resources/css/app.css` — Tailwind v4 entry; defines the sans font family (`Instrument Sans`) via `@theme { --font-sans: ... }`.
- `resources/css/filament/admin/theme.css` — ~780 lines of custom CSS that override Filament's default look-and-feel (sidebar, topbar, table headers/cells, auth layout, brand lockup).
- `vite.config.js` — Vite entry points include both `resources/css/app.css` and `resources/css/filament/admin/theme.css`; uses `@tailwindcss/vite` plugin and `laravel-vite-plugin/fonts` to serve `Instrument Sans` weights 400/500/600 from BunnyCDN.
- `package.json` — devDependencies: `tailwindcss ^4.0.0`, `@tailwindcss/vite ^4.0.0`, `vite ^8.0.0`, `laravel-vite-plugin ^3.1`.
- `app/Providers/Filament/AdminPanelProvider.php` — registers the Filament panel, sets `->colors(['primary' => Color::Amber])`, `->brandName('RSV Core System')`, `->brandLogo(...)`, `->favicon(...)`, `->viteTheme('resources/css/filament/admin/theme.css')`, and injects partials via `PanelsRenderHook::SIMPLE_LAYOUT_START`, `SIMPLE_PAGE_START`, `BODY_END`.
- `public/images/brand/` — SVG brand assets used by the login/auth panels (`rsv-core-system-logo-on-dark.svg`, `rsv-core-system-logo-on-light.svg`, mark variants).
- `resources/views/filament/partials/auth-brand-panel.blade.php`, `auth-lockup.blade.php`, `brand-logo.blade.php` — Blade partials injected into the simple auth layout hooks.

## Architecture & Conventions

### Two-entry build
Vite compiles two independent CSS bundles: one for public Blade views (Tailwind utility classes) and one for the Filament admin theme (custom overrides). They are not merged.

### Filament customization strategy
Instead of using Filament's PHP-based theme API extensively, the project opts for CSS-level overrides against Filament's generated class names (e.g. `.fi-sidebar`, `.fi-topbar`, `.fi-ta-table`, `.fi-simple-layout`). The theme file begins with:
```
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@source '../../../../app/Filament/**/*';
@source '../../../../resources/views/filament/**/*';
```
The `@source` directives let Tailwind scan Filament components so utility classes referenced in Filament Blade templates are included in the bundle.

### Branding tokens
Branding is centralized around the amber palette (`#f59e0b`, `#fbbf24`) and slate neutrals (`#111827`, `#0f172a`, `#64748b`, `#94a3b8`, `#cbd5e1`, `#e2e8f0`, `#f8fafc`). The active sidebar item uses an amber left border (`inset 3px 0 0 #f59e0b`) and amber text (`#fcd34d`). The auth page features a radial gradient accent at `rgb(245 158 11 / 0.1)` and a 3px amber gradient top bar on the card.

### Dark mode
Dark-mode variants are handled via the `.dark` selector prefix throughout `theme.css`. Sidebar background stays dark regardless of panel mode (see comments: "Sidebar selalu berlatar gelap, terlepas dari mode warna panel").

### Typography
Public views use `Instrument Sans` (loaded via Vite fonts plugin, weights 400/500/600). Filament overrides set consistent small-label typography: uppercase, letter-spaced headings in table headers (`font-size: 0.6875rem`, `letter-spacing: 0.06em`, `text-transform: uppercase`) and group labels (`font-size: 0.625rem`, `letter-spacing: 0.08em`).

### Responsive strategy
Responsive behavior is minimal and breakpoint-driven only where needed — notably the auth split layout switches to a two-column grid at `min-width: 1024px` (`@media (min-width: 1024px) { .fi-simple-layout { display: grid; ... } }`). No mobile-first utility classes are used in the custom CSS.

### Assets
Brand SVGs live under `public/images/brand/` and are selected via CSS toggling between `-on-light` and `-on-dark` variants (e.g. `.rsv-brand .rsv-brand-on-dark { display: none; }` toggled by `.dark` and `.fi-sidebar`).

## Conventions Observed

- All Filament visual tweaks go into `resources/css/filament/admin/theme.css`; there is no inline CSS or per-component stylesheet.
- Filament component class selectors are targeted directly (`.fi-sidebar`, `.fi-topbar`, `.fi-ta-table`, `.fi-simple-layout`, `.fi-simple-main`, etc.) rather than extending via a theme config.
- Branding colors are hard-coded as hex values in CSS; the only PHP-side color token is `Color::Amber` in `AdminPanelProvider.php`.
- Dark mode is implemented by duplicating rules under `.dark` selectors rather than using CSS variables for theming.
- The primary accent color is consistently amber (`#f59e0b` / `#fbbf24`); neutral grays follow the Tailwind slate scale.
- Fonts are served via the Vite `bunny()` helper for `Instrument Sans` weights 400/500/600; no other web fonts are declared.
- The Filament panel is registered with `->viteTheme('resources/css/filament/admin/theme.css')`, linking the CSS bundle to the panel.
- Auth branding is injected through Filament render hooks (`SIMPLE_LAYOUT_START`, `SIMPLE_PAGE_START`) pointing to Blade partials under `resources/views/filament/partials/`.