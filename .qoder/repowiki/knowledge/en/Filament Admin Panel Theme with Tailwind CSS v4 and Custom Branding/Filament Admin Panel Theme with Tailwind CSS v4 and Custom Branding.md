---
kind: frontend_style
name: Filament Admin Panel Theme with Tailwind CSS v4 and Custom Branding
category: frontend_style
scope:
    - '**'
source_files:
    - resources/css/app.css
    - resources/css/filament/admin/theme.css
    - vite.config.js
    - package.json
    - app/Providers/Filament/AdminPanelProvider.php
    - resources/views/filament/partials/brand-logo.blade.php
    - public/images/brand/favicon.svg
---

## Approach

The frontend styling of this Laravel + Filament admin panel is built on two layers:

1. **Tailwind CSS v4** (via `@tailwindcss/vite` plugin) for the public-facing Blade views, driven by `resources/css/app.css`.
2. **Filament's own theme system** for the admin panel, extended through a custom Vite entry at `resources/css/filament/admin/theme.css`, which imports Filament's base theme and overrides its component classes.

There is no SCSS/Sass pipeline, no CSS-in-JS, and no design-token library — styling is done directly in plain CSS files that are compiled by Vite.

## Key Files

- `resources/css/app.css` — Tailwind v4 entry point; defines the `--font-sans` theme token as `'Instrument Sans'` and registers `@source` paths for Blade views and Livewire-generated markup.
- `resources/css/filament/admin/theme.css` — The single source of truth for all admin-panel visual overrides: sidebar, topbar, tables, auth pages, scrollbar, and brand lockup.
- `vite.config.js` — Registers three Vite inputs (`app.css`, `filament/admin/theme.css`, `app.js`) and uses `laravel-vite-plugin/fonts` to fetch `Instrument Sans` weights 400/500/600 from Bunny Fonts.
- `app/Providers/Filament/AdminPanelProvider.php` — Configures the Filament panel: primary color set to `Color::Amber`, brand name/logo via a Blade view, favicon, SPA mode, collapsible sidebar groups, and the Vite theme path.
- `resources/views/filament/partials/brand-logo.blade.php` — Dual-variant SVG logo (`rsv-brand-on-light` / `rsv-brand-on-dark`) toggled by CSS.
- `public/images/brand/` — Contains the light/dark variants of the RSV Core System logo and mark, plus `favicon.svg`.
- `lang/id/*.php` — All user-facing strings are localized to Indonesian (`id` locale).

## Architecture and Conventions

### Filament theme extension pattern

`theme.css` starts with:

```css
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@source '../../../../app/Filament/**/*';
@source '../../../../resources/views/filament/**/*';
```

This imports Filament's generated theme first, then declares scan paths so Tailwind can purge unused Filament utility classes. Overrides target Filament's internal class names directly (e.g., `.fi-sidebar`, `.fi-topbar`, `.fi-ta-table`, `.fi-simple-layout`). There is no attempt to extend Filament's CSS variables — instead, concrete values are written inline.

### Color palette

The palette is anchored around amber/gold (`#f59e0b`, `#fbbf24`, `#fcd34d`) used as the accent and active state color, paired with a slate-based neutral scale (`#111827`, `#0f172a`, `#1e293b`, `#334155`, `#475569`, `#64748b`, `#94a3b8`, `#cbd5e1`, `#e2e8f0`, `#f1f5f9`, `#f8fafc`). Light and dark modes are handled via the `.dark` selector rather than CSS custom properties or a design-token map.

### Sidebar branding

The sidebar is forced to a dark background (`#111827` gradient) regardless of panel theme mode. The dual-variant logo approach hides/shows `.rsv-brand-on-light` vs `.rsv-brand-on-dark` based on both `.dark` and `.fi-sidebar` context selectors, documented in a comment: "Logo brand RSV Core System: pilih varian sesuai latar tempat logo tampil."

### Table styling convention

Tables use sticky uppercase column headers (`text-transform: uppercase`, `letter-spacing: 0.06em`, font size `0.6875rem`), compact row padding, a subtle hover highlight, and a visually anchored first column with bold weight. Sorted columns switch to amber (`#b45309` in light, `#fbbf24` in dark). Scrollbars are thin and styled per-theme.

### Auth page layout

On screens ≥ 1024px, the login/reset password screen switches to a two-column grid: a left content area and a right decorative brand panel (`.rsv-auth-brand`) with radial gradients and a dot-grid mask overlay. The brand panel is hidden on mobile via `display: none` and revealed inside a `@media (min-width: 1024px)` block.

### Font strategy

Font loading is delegated to `laravel-vite-plugin/fonts` with Bunny CDN integration, requesting only Instrument Sans weights 400/500/600. The Tailwind `--font-sans` token is overridden to prefer `'Instrument Sans'` before falling back to the system stack.

### Public vs admin separation

Public Blade views under `resources/views/` (e.g., `deliverments/document.blade.php`, `item-requests/document.blade.php`, `pdf/*.blade.php`) consume Tailwind utilities from `app.css`. Admin UI is entirely within Filament and styled exclusively through `theme.css`; there is no shared component library between the two.

## Conventions and Constraints

- **Admin styling is centralized**: All Filament overrides live in `resources/css/filament/admin/theme.css`; new visual changes should be added there rather than inline in Blade or resource definitions.
- **Dark mode is opt-in via `.dark` selectors**: Every themed rule has a matching `.dark .selector` variant — this is an observed convention across sidebar, topbar, tables, auth pages, and scrollbars.
- **Brand assets follow a naming pattern**: Light/dark variants share a base name and are suffixed `-on-light` / `-on-dark`, applied via sibling class visibility toggles.
- **Navigation is grouped into six semantic categories** defined in `AdminPanelProvider`: Gudang, Permintaan Barang, Pengiriman, Produksi, Integrasi Eksternal, Data Master — all marked `->collapsible()`.
- **Primary accent color is Amber**, configured once in `AdminPanelProvider` via `->colors(['primary' => Color::Amber])`.
- **All user-facing text is localized to Indonesian** under `lang/id/` (auth, pagination, passwords, validation).
- **Vite dev server runs on port 5174** with `strictPort: true` and ignores `storage/framework/views/**` from file watching.
- **No Tailwind config file exists** — configuration is done inline in `app.css` via `@theme { --font-sans: ... }` (Tailwind v4 style).
- **No responsive breakpoints are defined in Tailwind** — the project relies on Filament's built-in responsive behavior and the few custom `@media (min-width: 1024px)` blocks in `theme.css`.