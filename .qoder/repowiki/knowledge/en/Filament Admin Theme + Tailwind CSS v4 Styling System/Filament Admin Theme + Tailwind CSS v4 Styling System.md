---
kind: frontend_style
name: Filament Admin Theme + Tailwind CSS v4 Styling System
category: frontend_style
scope:
    - '**'
source_files:
    - resources/css/filament/admin/theme.css
    - resources/css/app.css
    - vite.config.js
    - package.json
    - app/Providers/Filament/AdminPanelProvider.php
---

## Approach

The application's frontend is a **Laravel + Filament admin panel** styled with **Tailwind CSS v4** (via `@tailwindcss/vite` plugin) and a custom Filament theme. There is no separate component library or design-system package — visual identity is implemented by overriding Filament's built-in CSS classes directly from a single stylesheet.

## Key files

- `resources/css/filament/admin/theme.css` — the only custom stylesheet; imports Filament's base theme via `@import '../../../../vendor/filament/filament/resources/css/theme.css'` and declares `@source` paths for both `app/Filament/**/*` Blade components and `resources/views/filament/**/*` so Tailwind can scan utility classes used in Filament pages.
- `resources/css/app.css` — entry point for the public app; imports Tailwind (`@import 'tailwindcss'`) and registers the `Instrument Sans` font via the Tailwind v4 `@theme` block.
- `vite.config.js` — Vite pipeline that compiles three inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, and `resources/js/app.js`. Uses `laravel-vite-plugin` plus `@tailwindcss/vite`; fonts are served through `bunny('Instrument Sans', { weights: [400, 500, 600] })`.
- `package.json` — dev dependencies are Tailwind CSS v4 (`^4.0.0`), `@tailwindcss/vite` (`^4.0.0`), Vite (`^8.0.0`), and `laravel-vite-plugin` (`^3.1`). No PostCSS, Sass, or other preprocessors.
- `app/Providers/Filament/AdminPanelProvider.php` — registers the Filament panel, sets the primary color to `Color::Amber`, points the panel at the custom theme via `->viteTheme('resources/css/filament/admin/theme.css')`, configures navigation groups, widgets, render hooks, and middleware.

## Architecture and conventions

### Filament theme overrides
All styling lives in one file (`resources/css/filament/admin/theme.css`). The project does not use Filament's token system (`--fi-color-*` CSS variables) or its `colors()` configuration beyond setting the primary palette to Amber. Instead it targets Filament's internal class names directly:

- Sidebar: `.fi-sidebar`, `.fi-sidebar-header`, `.fi-sidebar-nav`, `.fi-sidebar-group-label`, `.fi-sidebar-item-btn`, `.fi-active` state with an amber left-border accent (`#f59e0b`).
- Topbar: `.fi-topbar` with a frosted-glass look (`backdrop-filter: blur(12px)`).
- Tables: `.fi-ta-ctn`, `.fi-ta-table > thead > tr > th` (sticky header, uppercase labels), `.fi-ta-row` hover states, first-column anchor emphasis, selected-row amber tint, custom thin scrollbars.
- Auth / simple layout: `.fi-simple-layout`, `.fi-simple-main`, `.rsv-auth-brand`, `.rsv-auth-mark`, `.rsv-auth-brand-title`, etc., rendered via render hooks `SIMPLE_LAYOUT_START`, `SIMPLE_PAGE_START`, `BODY_END` in `AdminPanelProvider`.

### Color palette
Hardcoded throughout the stylesheet rather than defined as CSS custom properties:

- Backgrounds: slate-900 family (`#111827`, `#0f172a`, `#0b1220`) for dark surfaces; white/slate-50 (`#f8fafc`, `#f4f6fb`) for light surfaces.
- Text: zinc/slate scale (`#0f172a`, `#1f2937`, `#334155`, `#475569`, `#64748b`, `#94a3b8`, `#cbd5e1`, `#e2e8f0`, `#f1f5f9`, `#f8fafc`).
- Accent: amber (`#f59e0b`, `#fbbf24`, `#fcd34d`, `#d97706`, `#b45309`) — matches the Filament `primary => Color::Amber` registration.

### Typography
- Font family: `Instrument Sans` (loaded via Bunny Fonts in Vite) with fallbacks to `ui-sans-serif, system-ui, sans-serif, Apple Color Emoji, Segoe UI Emoji, Segoe UI Symbol, Noto Color Emoji`.
- Headings use tight letter-spacing (`-0.025em`, `-0.03em`); body text uses line-heights around `1.25–1.7`.
- Table headers are uppercase with `letter-spacing: 0.06em` and small font sizes (`0.6875rem`).

### Dark mode
Every rule set has a corresponding `.dark .selector` variant. The project relies on Filament's built-in dark-mode class strategy (no explicit `prefers-color-scheme` toggle code in these files).

### Responsive strategy
Breakpoints are applied inline via CSS `@media (min-width: 1024px)` blocks (e.g., the auth page switches to a two-column grid on large screens). No Tailwind breakpoint utilities appear in the custom CSS — the file uses raw media queries.

### Blade integration
Custom Blade views under `resources/views/filament/` (pages, partials like `auth-brand-panel.blade.php`, `auth-lockup.blade.php`, `infinite-scroll-spa-fix.blade.php`) are scanned by Tailwind via the `@source` directive in `theme.css`. Public-facing Blade templates live under `resources/views/deliveries/`, `item-requests/`, `pdf/`, `livewire/`, and `layouts/`.

## Conventions and constraints

- All custom styles go into `resources/css/filament/admin/theme.css`; there is no per-component CSS file and no SCSS/Sass layer.
- Filament component classes are targeted by their generated class names (e.g., `.fi-sidebar`, `.fi-ta-table`, `.fi-simple-layout`) rather than being wrapped in custom wrapper elements — this is enforced by the direct selector usage throughout the stylesheet.
- Colors are hard-coded hex values; no design-token variables or CSS custom properties are defined for reuse across rules.
- The Filament panel's primary color is configured once in `AdminPanelProvider` as `Color::Amber` and mirrored manually in the stylesheet.
- Dark-mode variants are written explicitly with the `.dark` prefix on selectors; no `dark:` Tailwind utilities are used in the custom CSS.
- The build pipeline is fixed to Tailwind v4 (`@tailwindcss/vite` plugin, `@import 'tailwindcss'` syntax) — upgrading would require changing both `package.json` and the import style.
- Fonts are declared in `vite.config.js` via the `bunny` helper and referenced in `resources/css/app.css` through the Tailwind v4 `@theme` block.