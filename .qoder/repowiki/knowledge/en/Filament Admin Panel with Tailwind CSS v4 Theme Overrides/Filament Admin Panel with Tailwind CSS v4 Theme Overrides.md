---
kind: frontend_style
name: Filament Admin Panel with Tailwind CSS v4 Theme Overrides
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
    - public/images/brand/favicon.svg
---

## Approach

The RSV Core System is a Laravel application whose UI is an **admin panel built on Filament** (v3). Frontend styling is handled by two layers:

1. **Tailwind CSS v4** (`tailwindcss@^4`, `@tailwindcss/vite`) for the public-facing assets under `resources/css/app.css`.
2. A **Filament theme override** at `resources/css/filament/admin/theme.css` that imports Filament's base theme and re-styles sidebar, topbar, tables, auth pages, and brand lockup via raw CSS selectors prefixed with `.fi-*`.

Vite is the build tool (`laravel-vite-plugin` + `@tailwindcss/vite`). The Vite entry points are `resources/css/app.css`, `resources/css/filament/admin/theme.css`, and `resources/js/app.js`. Fonts are served through `bunny('Instrument Sans', { weights: [400, 500, 600] })` in `vite.config.js`.

## Key Files

- `resources/css/filament/admin/theme.css` — the single source of Filament visual overrides (sidebar, topbar, table headers, auth layout, brand lockup).
- `resources/css/app.css` — Tailwind v4 entry; declares the `--font-sans` theme token as `'Instrument Sans'` plus system fallbacks.
- `vite.config.js` — registers both CSS inputs, Tailwind plugin, and Bunny font loader.
- `app/Providers/Filament/AdminPanelProvider.php` — wires Filament panel colors (`Color::Amber`), brand logo view, favicon, SPA mode, sidebar width (`16rem`), navigation groups, render hooks, and the Vite theme path.
- `resources/views/filament/partials/auth-brand-panel.blade.php` and `auth-lockup.blade.php` — injected into Filament's simple layout via `PanelsRenderHook::SIMPLE_LAYOUT_START` / `SIMPLE_PAGE_START`.
- `public/images/brand/` — SVG brand assets (logo/mark variants for light/dark backgrounds).

## Architecture & Conventions

### Filament theme layering
The theme file starts with `@import '../../../../vendor/filament/filament/resources/css/theme.css';` and then adds component-level overrides. It also declares `@source` paths so Tailwind can scan Filament Blade views for utility classes used inside them.

### Color palette
- Primary accent is **amber/gold** (`#f59e0b`, `#fbbf24`, `#fcd34d`) — set via `->colors(['primary' => Color::Amber])` and echoed throughout the CSS (active sidebar indicator, sorted column header, auth card top-bar gradient, feature-list bullet).
- Sidebar background is a dark slate gradient (`#111827` → `#0f172a`) and is forced dark regardless of panel color mode.
- Topbar uses a translucent white (`rgb(255 255 255 / 0.96)`) with backdrop blur on light mode and a matching dark variant.
- Body background for auth pages is `#f4f6fb` (light) / `#0b1220` (dark).

### Typography
- Font family is `Instrument Sans` (loaded via Bunny CDN at weights 400/500/600) declared as the Tailwind `--font-sans` theme token.
- Headings use tight letter-spacing (`-0.02em` to `-0.03em`) and bold weights (600–700).
- Table headers are uppercase, small caps-style (`font-size: 0.6875rem`, `letter-spacing: 0.06em`, `text-transform: uppercase`).

### Dark mode
Every major style block has a `.dark .fi-*` counterpart. The project uses Filament's built-in dark-mode class strategy rather than a custom toggle.

### Branding
- Logo variants are split into `.rsv-brand-on-light` and `.rsv-brand-on-dark` (and similarly `.rsv-auth-mark-on-*`), toggled via CSS `display: none/block` rules depending on `.dark` or sidebar context.
- The admin panel's brand name is set to `RSV Core System` and its logo is rendered from `filament.partials.brand-logo`.
- Favicon is `images/brand/favicon.svg`.

### Layout
- Sidebar width is fixed at `16rem` via `->sidebarWidth('16rem')`.
- Auth login page uses a two-column grid at `min-width: 1024px`: left side is the form, right side is the branded panel injected via `PanelsRenderHook::SIMPLE_LAYOUT_START`.
- Tables get sticky headers, compact row padding, rounded containers, and a thin/custom webkit scrollbar.

### Responsive strategy
Responsive behavior is expressed with standard CSS media queries (`@media (min-width: 1024px)`) rather than Tailwind breakpoints — e.g., the auth page splits into two columns only at 1024px, and the brand panel is hidden below that breakpoint.

## Conventions & Constraints

- All Filament visual customization goes through `resources/css/filament/admin/theme.css`; it is the only place where `.fi-*` selectors are written.
- The Filament panel is registered exclusively in `AdminPanelProvider`; colors, brand, favicon, sidebar width, and the Vite theme path are configured there.
- Brand images come in paired light/dark variants and are selected via CSS class visibility rules (`.rsv-brand-on-light` / `.rsv-brand-on-dark`), never via JS.
- The primary accent color is consistently amber/gold across sidebar active states, sorted table headers, auth card top bar, and feature bullets.
- Dark-mode styles are provided as parallel `.dark .fi-*` blocks for every significant light-mode rule.
- Public-facing CSS lives under `resources/css/app.css` and uses Tailwind v4's new `@theme` syntax; Filament theme CSS does not use Tailwind utilities directly but imports Filament's base theme first.
- Fonts are loaded through the Bunny CDN integration in `vite.config.js` and referenced via the Tailwind `--font-sans` token.