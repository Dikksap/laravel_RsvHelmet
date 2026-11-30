---
kind: frontend_style
name: Filament v5 Admin Panel Styling with Tailwind CSS v4 and Custom Dark Theme
category: frontend_style
scope:
    - '**'
source_files:
    - resources/css/filament/admin/theme.css
    - resources/css/app.css
    - vite.config.js
    - package.json
---

## Overview

The frontend styling of this Laravel Filament admin panel is built on **Tailwind CSS v4** (via `@tailwindcss/vite`) for the application layer and a hand-written **CSS theme override** that targets Filament's internal component classes. The build pipeline uses **Vite** with the Laravel plugin, and fonts are served through Bunny CDN via `laravel-vite-plugin/fonts`.

## Key Files and Packages

- `resources/css/app.css` — Tailwind entry point; imports Tailwind v4, declares `@source` paths for Blade views, and sets the `--font-sans` design token to `'Instrument Sans'`.
- `resources/css/filament/admin/theme.css` — Primary style file (~738 lines). Imports Filament's base theme via `@import '../../../../vendor/filament/filament/resources/css/theme.css'`, registers source directories for Tailwind scanning (`app/Filament/**/*`, `resources/views/filament/**/*`), and overrides Filament's default look-and-feel.
- `vite.config.js` — Vite config registering three inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, and `resources/js/app.js`; also configures font loading for Instrument Sans (weights 400, 500, 600).
- `package.json` — Declares `tailwindcss ^4.0.0`, `@tailwindcss/vite ^4.0.0`, `vite ^8.0.0`, and `laravel-vite-plugin ^3.1` as dev dependencies.
- `public/css/filament/filament/app.css` — Compiled output of the Filament theme.
- `public/fonts/filament/filament/inter/` — Pre-baked Inter webfonts used by Filament's default theme.

## Architecture and Conventions

### Two-layer styling approach

1. **Application layer (Tailwind v4)** — `resources/css/app.css` is the only place Tailwind utilities are declared. It uses the new v4 syntax (`@import 'tailwindcss'` without a separate `tailwind.config.js`) and the `@theme` block to define the `--font-sans` CSS custom property. Blade views under `resources/views/` are scanned via `@source` so utility classes in Blade templates are picked up at build time.

2. **Filament theme override layer (plain CSS)** — `resources/css/filament/admin/theme.css` does not use Tailwind. Instead it directly targets Filament's internal class names (prefixed `fi-*`, e.g. `.fi-sidebar`, `.fi-topbar`, `.fi-ta-table`, `.fi-simple-layout`). This is the single source of truth for the admin panel's visual identity.

### Design tokens and color system

The theme defines a cohesive dark-first palette centered on a slate/gray base with an amber/gold accent:

- Backgrounds: `#111827` / `#0f172a` (sidebar), `#0b1220` (auth brand panel), `#f8fafc` (light table header).
- Text: `#f8fafc` / `#e2e8f0` (light text), `#94a3b8` / `#64748b` (muted labels), `#0f172a` (primary headings).
- Accent: `#f59e0b` / `#fbbf24` / `#fcd34d` (amber/gold) used for active sidebar states, top gradient bar, auth mark gradient, and selected rows.
- Borders/dividers: `rgb(255 255 255 / 0.08)` in dark mode, `#e5e7eb` / `#e2e8f0` in light mode.

These values are written inline as raw hex/rgba literals rather than being referenced from CSS variables or a design-token file.

### Dark mode strategy

Dark mode is implemented by duplicating every rule under a `.dark` selector prefix (e.g. `.fi-sidebar { ... }` followed by `.dark .fi-sidebar { ... }`). There is no use of `@media (prefers-color-scheme: dark)` or Tailwind's `dark:` variant — the `.dark` class is expected to be applied at the document root by Filament's own theme toggle.

### Component-level conventions observed in `theme.css`

- **Sidebar** (`.fi-sidebar`): dark gradient background, uppercase group labels (`text-transform: uppercase`, `letter-spacing: 0.08em`, `font-size: 0.625rem`), active item highlighted with a left gold border (`inset 3px 0 0 #f59e0b`) and gold icon/text.
- **Topbar** (`.fi-topbar`): light glass-like appearance in light mode (`background-color: rgb(255 255 255 / 0.96)`, `backdrop-filter: blur(12px)`), dark translucent equivalent in dark mode.
- **Tables** (`.fi-ta-*`): sticky uppercase headers (`position: sticky; top: 0; text-transform: uppercase; letter-spacing: 0.06em`), compact row padding (`padding-block: 0.5625rem`), hover highlight, first column bolded as a visual anchor, thin custom scrollbar styled via `::-webkit-scrollbar` and `scrollbar-color`.
- **Auth pages** (`.fi-simple-layout`, `.rsv-auth-*`): split two-column layout on `min-width: 1024px` using CSS Grid; left side is a branded dark panel (`.rsv-auth-brand`) with radial gradients and a dot-grid overlay generated via `::before`/`::after` pseudo-elements; right side contains the login form with rounded inputs (`border-radius: 0.75rem`) and a gold-shadowed primary button.

### Build and asset pipeline

- Vite compiles both CSS entry points (`resources/css/app.css` and `resources/css/filament/admin/theme.css`) into the public directory.
- Fonts are loaded dynamically from Bunny CDN for Instrument Sans (weights 400, 500, 600); Filament's default Inter fonts remain vendored under `public/fonts/filament/filament/inter/`.
- No SCSS/Sass, PostCSS plugins, or CSS-in-JS libraries are present.

## Conventions and Constraints

- Filament component classes are targeted directly by their internal names (`.fi-*` selectors such as `.fi-sidebar`, `.fi-topbar`, `.fi-ta-table`, `.fi-simple-layout`, `.fi-input-wrp`, `.fi-btn`). These are not part of a public API and may break on Filament upgrades — the theme file is the sole place where these overrides live.
- All Filament overrides are placed exclusively in `resources/css/filament/admin/theme.css`; no other CSS files contain Filament-specific rules.
- Tailwind v4 is configured declaratively inside `app.css` via `@import 'tailwindcss'` and `@theme`; there is no `tailwind.config.js` file in the repository.
- Dark-mode variants are expressed as explicit `.dark` selector prefixes duplicated per rule, not via Tailwind's `dark:` utility variant.
- Branding colors (slate + amber/gold) are hardcoded as literal hex/rgba values throughout the theme file rather than being centralized in CSS custom properties or a design-token manifest.
- Responsive breakpoints are defined inline with `@media (min-width: 1024px)` rather than using Tailwind breakpoint utilities, because the Filament overrides are plain CSS.
- Blade views under `resources/views/filament/` and PHP classes under `app/Filament/` are registered via `@source` directives so Tailwind can scan them for utility classes.