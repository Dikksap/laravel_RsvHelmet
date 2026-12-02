---
kind: frontend_style
name: Filament Admin Theme with Tailwind v4 and Custom Branding
category: frontend_style
scope:
    - '**'
source_files:
    - app/Providers/Filament/AdminPanelProvider.php
    - resources/css/filament/admin/theme.css
    - resources/css/app.css
    - vite.config.js
    - package.json
    - resources/views/filament/partials/auth-brand-panel.blade.php
    - resources/views/filament/partials/auth-lockup.blade.php
    - resources/views/filament/partials/brand-logo.blade.php
---

## System / Approach

The frontend is a **Laravel + Filament admin panel** (single-panel `admin` at `/admin`) styled via:

- **Tailwind CSS v4** (`tailwindcss@^4.0.0`, `@tailwindcss/vite@^4.0.0`) driven through Vite.
- A **Filament custom theme** registered via `->viteTheme('resources/css/filament/admin/theme.css')` in `AdminPanelProvider`, which imports the framework's base theme and overrides it with hand-written CSS targeting Filament's internal class names (`fi-*`).
- Blade views under `resources/views/filament/**` for page shells, partials, and Livewire components; public pages use `resources/views/layouts/public.blade.php`.
- Fonts are served via `laravel-vite-plugin/fonts` using Bunny CDN to load `Instrument Sans` (weights 400/500/600).

There is no separate design-token system or component library beyond Filament's built-in primitives; visual identity is expressed as raw CSS variables and color literals in one stylesheet.

## Key Files

- `app/Providers/Filament/AdminPanelProvider.php` — registers the panel, primary color (`Color::Amber`), brand logo view, favicon, navigation groups, render hooks, and the Vite theme entry point.
- `resources/css/filament/admin/theme.css` (~784 lines) — the sole style source: imports Filament's base theme, declares `@source` paths for scanning, then overrides sidebar, topbar, tables, auth layout, and brand lockup.
- `resources/css/app.css` — Tailwind v4 entry importing `@tailwindcss` and defining the `--font-sans` token.
- `vite.config.js` — Vite config wiring `resources/css/app.css`, `resources/css/filament/admin/theme.css`, and `resources/js/app.js`; also configures font loading via `bunny('Instrument Sans', …)`.
- `package.json` — dev dependencies only (`tailwindcss`, `@tailwindcss/vite`, `vite`, `laravel-vite-plugin`, `concurrently`).
- `public/images/brand/*` — SVG assets used by the brand logo and auth lockup (`rsv-core-system-logo-on-dark.svg`, `rsv-core-system-mark-on-light.svg`, etc.).
- `resources/views/filament/partials/auth-brand-panel.blade.php`, `auth-lockup.blade.php`, `brand-logo.blade.php` — Blade fragments injected via `PanelsRenderHook`.

## Architecture and Conventions

1. **Single-source-of-truth stylesheet.** All UI styling lives in `resources/css/filament/admin/theme.css`. It begins with `@import '../../../../vendor/filament/filament/resources/css/theme.css'` and `@source` directives pointing at `app/Filament/**` and `resources/views/filament/**` so Tailwind can scan Filament component classes.
2. **Overrides via Filament internal selectors.** The theme does not define a Tailwind config; instead it targets Filament's generated class names directly (e.g. `.fi-sidebar`, `.fi-ta-table`, `.fi-simple-layout`, `.fi-topbar`). This is an explicit convention: customization goes into this file rather than inline styles or per-component CSS.
3. **Dark-mode support.** Every override has a matching `.dark .fi-*` variant, establishing dark mode as a first-class concern across sidebar, topbar, tables, auth cards, and scrollbars.
4. **Brand tokens are hard-coded colors.** The accent is amber (`#f59e0b`, `#fbbf24`, `#fcd34d`) — consistent with `Color::Amber` set in `AdminPanelProvider`. Dark backgrounds use slate-900 family (`#111827`, `#0f172a`, `#0b1220`). There is no centralized token file; these values are repeated throughout the stylesheet.
5. **Responsive breakpoints are Tailwind defaults.** The only media query in the theme is `@media (min-width: 1024px)` for the split-screen auth layout; otherwise responsive behavior relies on Filament's own responsive utilities.
6. **Blade-driven brand assets.** The logo is rendered through a view (`filament.partials.brand-logo`) and the auth side panel is injected via `PanelsRenderHook::SIMPLE_LAYOUT_START` / `SIMPLE_PAGE_START`, keeping branding out of the provider's fluent API.
7. **Public-facing pages are minimal.** `resources/css/app.css` only sets the font family; there is no Tailwind utility usage in public Blade templates beyond what Filament provides. The production-output form at `/hasil-produksi` is a guest-accessible Livewire form whose styling comes from Filament's default theme plus the overrides above.

## Conventions and Constraints

- **All Filament UI customization belongs in `resources/css/filament/admin/theme.css`.** New visual changes should extend this file rather than adding new CSS files; the Vite build only compiles the two entries declared in `vite.config.js`.
- **Dark-mode variants are mandatory for every override.** The existing stylesheet pairs every light-mode rule with a `.dark` counterpart; this pattern is enforced by the codebase itself (every selector has a dark variant).
- **Brand imagery uses paired light/dark SVGs.** Assets follow the naming pattern `*-on-light.svg` / `*-on-dark.svg` and are toggled via CSS `display: none` rules keyed on `.dark` and `.fi-sidebar` contexts (see `.rsv-brand`, `.rsv-auth-mark`).
- **Primary color is fixed to Amber.** `AdminPanelProvider` sets `->colors(['primary' => Color::Amber])` and the stylesheet hard-codes amber hex values; changing the brand accent requires updating both locations.
- **Font family is defined once in Tailwind's theme.** `resources/css/app.css` defines `--font-sans: 'Instrument Sans', …` and Vite loads the font weights via `bunny('Instrument Sans', { weights: [400, 500, 600] })`; other fonts are not introduced elsewhere.
- **No Tailwind utility classes are written in Blade templates.** The app.css `@source` directives scan Blade views, but the repository contains no custom utility declarations — all styling is done through Filament's component classes plus the overrides in `theme.css`.