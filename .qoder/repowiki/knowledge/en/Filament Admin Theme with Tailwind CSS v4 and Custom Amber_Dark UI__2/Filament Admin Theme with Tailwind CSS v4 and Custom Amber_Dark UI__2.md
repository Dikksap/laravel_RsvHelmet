---
kind: frontend_style
name: Filament Admin Theme with Tailwind CSS v4 and Custom Amber/Dark UI
category: frontend_style
scope:
    - '**'
source_files:
    - resources/css/app.css
    - resources/css/filament/admin/theme.css
    - vite.config.js
    - package.json
    - app/Providers/Filament/AdminPanelProvider.php
    - resources/views/filament/partials/auth-brand-panel.blade.php
    - resources/views/filament/partials/auth-lockup.blade.php
---

## Approach

The frontend styling is built on two layers:

1. **Public-facing pages** (Blade views, Livewire forms, PDFs) use **Tailwind CSS v4** via `@tailwindcss/vite` in Vite. The entry point is `resources/css/app.css`, which imports Tailwind and registers Blade view paths through `@source`. Fonts are served at runtime by `laravel-vite-plugin/fonts` using the Bunny CDN to fetch `Instrument Sans` (weights 400/500/600).
2. **Admin panel** (Filament) uses Filament's theme system: `AdminPanelProvider` sets the primary color to `Color::Amber`, points to a custom Vite theme file (`resources/css/filament/admin/theme.css`) via `->viteTheme(...)`, and injects custom Blade partials through `PanelsRenderHook`s for the login/auth screens.

There is no SCSS preprocessor, no separate `tailwind.config.js` — Tailwind v4 uses the inline `@theme { --font-sans: ... }` block in `app.css` as its only design token declaration.

## Key Files

- `resources/css/app.css` — Tailwind v4 entry; font theme token.
- `resources/css/filament/admin/theme.css` — All Filament overrides (sidebar, topbar, tables, auth layout, brand panel).
- `vite.config.js` — Declares both CSS entries (`resources/css/app.css` and `resources/css/filament/admin/theme.css`) plus the Bunny font plugin.
- `package.json` — Dependencies: `tailwindcss ^4.0.0`, `@tailwindcss/vite ^4.0.0`, `vite ^8.0.0`, `laravel-vite-plugin ^3.1`.
- `app/Providers/Filament/AdminPanelProvider.php` — Registers Filament panel, primary color (`Amber`), sidebar width (`16rem`), navigation groups, and render hooks for the branded auth page.
- `resources/views/filament/partials/auth-brand-panel.blade.php` and `auth-lockup.blade.php` — Injected into the simple layout to render the split-screen branded login.
- `public/build/`, `public/css/filament/filament/app.css` — Compiled assets.

## Architecture and Conventions

### Filament theme overrides
`theme.css` begins with `@import '../../../../vendor/filament/filament/resources/css/theme.css';` and then redefines `.fi-*` classes directly rather than using Filament's `--c-*` CSS variables. Overrides cover:

- Sidebar (`.fi-sidebar`): dark gradient background (`#111827` → `#0f172a`), amber active indicator (`box-shadow: inset 3px 0 0 #f59e0b`), uppercase group labels, rounded item buttons.
- Topbar (`.fi-topbar`): frosted glass effect via `backdrop-filter: blur(12px)`.
- Tables (`.fi-ta-*`): sticky uppercase headers, compact row padding, amber-selected rows, thin/custom webkit scrollbars.
- Auth/simple layout (`.fi-simple-*`): split grid on `≥1024px`, radial amber accent behind the form card, rounded inputs/buttons with an amber shadow.
- Brand panel (`.rsv-auth-*`): dark left panel with radial gradients, dot-grid mask overlay, feature list with inline SVG checkmarks.

Both light and dark modes are handled explicitly with `.dark .selector` variants throughout the file.

### Color system
No centralized tokens beyond the single Amber primary set in `AdminPanelProvider`. Colors used across the theme are hard-coded hex values:
- Slate neutrals: `#111827`, `#0f172a`, `#0b1220`, `#1f2937`, `#334155`, `#475569`, `#64748b`, `#94a3b8`, `#cbd5e1`, `#e2e8f0`, `#f1f5f9`, `#f8fafc`, `#fcd34d`.
- Amber accent: `#f59e0b`, `#fbbf24`, `#fcd34d`, `#d97706`, `#b45309`.
- Sky blue secondary glow: `#38bdf8`.

### Typography
Only one font family is declared: `Instrument Sans` (via Bunny CDN). Font sizes are mostly in `rem`/`em` units (e.g. `0.8125rem`, `0.6875rem`, `clamp(1.75rem, 2.2vw, 2.5rem)`). Letter-spacing is used liberally for uppercase labels (`0.06em`, `0.08em`, `0.16em`).

### Responsive strategy
Breakpoints are applied via standard CSS `@media` rules (not Tailwind utilities), primarily:
- `min-width: 1024px` for the split-screen auth layout and brand panel visibility.
- `hover: hover` media query for table row hover states.
- Fluid typography via `clamp()` for the brand headline.

### Blade + Filament integration
Custom Blade partials under `resources/views/filament/partials/` are injected into Filament's simple layout through `PanelsRenderHook::SIMPLE_LAYOUT_START` and `SIMPLE_PAGE_START`, allowing the branded left panel and lockup to be rendered inside Filament's auth flow without overriding core templates.

## Conventions and Constraints

- Filament overrides are written as raw CSS targeting Filament's internal class names (`.fi-sidebar`, `.fi-ta-*`, `.fi-simple-*`, etc.) rather than extending Filament's theme configuration or CSS variables — this is the established pattern in `theme.css`.
- Both light and dark variants of every override are explicitly provided via `.dark .selector` selectors; there is no reliance on automatic dark-mode inheritance from Filament's base theme.
- The admin panel's primary color is centrally defined once in `AdminPanelProvider` via `->colors(['primary' => Color::Amber])`; the CSS layer mirrors this choice with amber hex values but does not reference it programmatically.
- The public site has no Tailwind config file; all customization lives in the `@theme` block inside `resources/css/app.css` (only `--font-sans` is overridden).
- Fonts are loaded at runtime through `laravel-vite-plugin/fonts` with the Bunny CDN; no local font files are committed.
- Vite serves the dev server on port `5174` with `strictPort: true` and ignores compiled Blade views in the watcher.
- The Filament theme CSS declares its sources via `@source` pointing at `app/Filament/**/*` and `resources/views/filament/**/*` so Tailwind can purge unused styles from those directories.