# Styling and Theming

<cite>
**Referenced Files in This Document**
- [app.css](file://resources/css/app.css)
- [theme.css](file://resources/css/filament/admin/theme.css)
- [vite.config.js](file://vite.config.js)
- [package.json](file://package.json)
- [public.blade.php](file://resources/views/layouts/public.blade.php)
- [brand-logo.blade.php](file://resources/views/filament/partials/brand-logo.blade.php)
- [auth-brand-panel.blade.php](file://resources/views/filament/partials/auth-brand-panel.blade.php)
</cite>

## Update Summary
**Changes Made**
- Updated Filament Admin Panel Theming section to document new branding CSS classes (.rsv-brand, .rsv-auth-mark, .rsv-auth-brand)
- Added documentation for responsive logo display with dark/light mode switching
- Enhanced sidebar branding consistency across panel color modes
- Updated component customization details to include new brand utilities
- Added references to new Blade partials that implement the branding system

## Table of Contents
1. [Introduction](#introduction)
2. [Project Structure](#project-structure)
3. [Core Components](#core-components)
4. [Architecture Overview](#architecture-overview)
5. [Detailed Component Analysis](#detailed-component-analysis)
6. [Dependency Analysis](#dependency-analysis)
7. [Performance Considerations](#performance-considerations)
8. [Troubleshooting Guide](#troubleshooting-guide)
9. [Conclusion](#conclusion)

## Introduction
This document explains the styling system and theming approach used by the application. It covers:
- Tailwind CSS v4 utility-first architecture and custom styles in app.css
- Filament admin panel theming via theme.css, including color schemes, typography, and component customization
- **Updated**: New branding system with responsive logo display and dark/light mode switching
- Vite build configuration for asset compilation, CSS processing, and optimization
- Responsive design patterns, breakpoints, and mobile-first usage
- Guidelines for adding new styles, maintaining consistency, and optimizing performance (CSS purging and lazy loading)

## Project Structure
The styling assets are organized into two primary entry points:
- Public-facing site styles: resources/css/app.css
- Filament admin panel theme overrides: resources/css/filament/admin/theme.css

Vite compiles these assets and injects them into Blade views. The public layout includes the compiled CSS and fonts.

```mermaid
graph TB
A["resources/css/app.css"] --> C["Vite Build"]
B["resources/css/filament/admin/theme.css"] --> C
D["resources/js/app.js"] --> C
C --> E["public/build/assets/*"]
F["resources/views/layouts/public.blade.php"] --> G["Browser"]
H["brand-logo.blade.php"] --> I["Sidebar Branding"]
J["auth-brand-panel.blade.php"] --> K["Auth Page Branding"]
I --> C
K --> C
E --> G
```

**Diagram sources**
- [app.css:1-11](file://resources/css/app.css#L1-L11)
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)
- [vite.config.js:6-22](file://vite.config.js#L6-L22)
- [public.blade.php:12-16](file://resources/views/layouts/public.blade.php#L12-L16)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)

**Section sources**
- [app.css:1-11](file://resources/css/app.css#L1-L11)
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)
- [vite.config.js:6-22](file://vite.config.js#L6-L22)
- [public.blade.php:12-16](file://resources/views/layouts/public.blade.php#L12-L16)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)

## Core Components
- Tailwind CSS v4 is imported directly in app.css using @import 'tailwindcss'.
- Custom font theme is defined via @theme to set the sans-serif font stack.
- Source scanning directives ensure Tailwind scans Blade views and Livewire components for class usage.
- Filament theme.css imports the base Filament theme and then applies extensive customizations for sidebar, topbar, auth pages, and **newly enhanced** brand elements.

Key responsibilities:
- app.css: Base Tailwind setup, font theme, and source scanning.
- theme.css: Filament-specific overrides for colors, typography, layout, interactive states, and **comprehensive branding system**.
- vite.config.js: Asset inputs, font loading, Tailwind plugin integration, dev server settings.
- public.blade.php: Injects compiled assets and sets global body classes.
- **New**: brand-logo.blade.php: Implements responsive logo switching between light/dark variants.
- **New**: auth-brand-panel.blade.php: Provides branded authentication page panel with feature highlights.

**Section sources**
- [app.css:1-11](file://resources/css/app.css#L1-L11)
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)
- [vite.config.js:6-22](file://vite.config.js#L6-L22)
- [public.blade.php:18-18](file://resources/views/layouts/public.blade.php#L18-L18)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)

## Architecture Overview
The styling pipeline integrates Tailwind CSS with Vite and Blade:
- Tailwind v4 processes utilities and theme variables from app.css.
- Filament's base theme is extended by theme.css with **enhanced branding capabilities**.
- Vite compiles CSS/JS and serves them during development; production builds optimize assets.
- Blade templates include compiled assets and use Tailwind utility classes throughout.
- **New**: Branding system provides consistent visual identity across all interface contexts.

```mermaid
sequenceDiagram
participant Dev as "Developer"
participant Vite as "Vite"
participant TW as "Tailwind CSS"
participant Fil as "Filament Theme"
participant Brand as "Brand System"
participant Blade as "Blade Layout"
participant Browser as "Browser"
Dev->>Vite : Start dev server / build
Vite->>TW : Process app.css (@import tailwindcss, @theme, @source)
Vite->>Fil : Compile theme.css (imports base Filament theme + overrides)
Vite->>Brand : Process brand CSS classes
Vite-->>Blade : Emit compiled CSS/JS assets
Blade-->>Browser : Render HTML with @vite() and @fonts
Browser-->>Dev : Hot reload on changes
```

**Diagram sources**
- [vite.config.js:6-22](file://vite.config.js#L6-L22)
- [app.css:1-11](file://resources/css/app.css#L1-L11)
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)
- [public.blade.php:12-16](file://resources/views/layouts/public.blade.php#L12-L16)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)

## Detailed Component Analysis

### Tailwind CSS Setup in app.css
- Imports Tailwind v4 core.
- Declares @source directives to scan Blade views and pagination views for class usage.
- Defines a custom font stack under @theme for consistent typography across the app.

Responsibilities:
- Establishes the base utility framework.
- Ensures unused classes are purged at build time based on scanned sources.
- Sets the default sans-serif font family globally.

Guidelines:
- Prefer Tailwind utility classes over custom CSS when possible.
- Extend the theme via @theme for shared tokens like fonts.
- Keep custom CSS minimal and scoped to specific components.

**Section sources**
- [app.css:1-11](file://resources/css/app.css#L1-L11)

### Filament Admin Panel Theming in theme.css
- Imports the base Filament theme to inherit defaults.
- Overrides sidebar background, header, active item indicators, icons, and user menu interactions.
- Customizes topbar appearance, including backdrop blur, hover states, and dark mode variants.
- Styles authentication pages with a split layout on large screens, branded left panel, and refined form controls.
- Uses responsive media queries to adjust layouts and visual effects at 1024px and above.

**Updated** Extensive branding system now includes:

#### Brand Logo System (.rsv-brand)
- **Responsive logo container** with flexible sizing constraints
- **Dark/light mode switching** with separate image variants
- **Sidebar-specific styling** ensuring consistent appearance regardless of panel color mode
- **Proper aspect ratio handling** with max-width and height constraints

#### Authentication Mark (.rsv-auth-mark)
- **Fixed-size branding element** (2.5rem × 2.5rem) with rounded corners
- **Shadow effects** for visual prominence
- **Dark/light variant switching** similar to main brand logo
- **Object-fit containment** for proper image scaling

#### Auth Brand Panel (.rsv-auth-brand)
- **Full-screen branding panel** visible only on large screens (1024px+)
- **Gradient backgrounds** with decorative overlays
- **Feature highlights** with custom bullet points
- **Responsive typography** using clamp() for fluid scaling
- **Grid-based layout** with proper spacing and alignment

Color scheme highlights:
- Dark sidebar with subtle gradients and high-contrast text.
- Amber accent colors for active states and branding.
- Neutral slate tones for text and borders with dark mode adjustments.

Typography:
- Consistent font weights and letter-spacing for headings and labels.
- Clear hierarchy for headers, subheadings, and body copy.

Component customization:
- Sidebar items, groups, and footer spacing and transitions.
- Topbar icon buttons and user menu triggers with hover/focus states.
- Auth page card shapes, shadows, and decorative backgrounds.
- **Enhanced brand integration** across all interface contexts.

Responsive behavior:
- Grid-based split layout for auth pages at 1024px+.
- Conditional visibility of brand panel and decorative elements.
- **Fluid typography** and spacing for optimal viewing across devices.

```mermaid
flowchart TD
Start(["theme.css loaded"]) --> ImportBase["Import base Filament theme"]
ImportBase --> SidebarStyles["Override sidebar colors, spacing, and active states"]
SidebarStyles --> BrandSystem["Implement .rsv-brand logo system"]
BrandSystem --> AuthMark["Style .rsv-auth-mark branding element"]
AuthMark --> AuthPanel["Create .rsv-auth-brand full panel"]
AuthPanel --> TopbarStyles["Customize topbar background, blur, and button states"]
TopbarStyles --> MediaQueries["Apply responsive rules at 1024px+"]
MediaQueries --> End(["Theme ready for admin panel"])
```

**Diagram sources**
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)

**Section sources**
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)

### Brand Implementation in Blade Partials

#### Brand Logo Partial
The brand-logo.blade.php partial implements the responsive logo system:
- **Dual image strategy** with light and dark variants
- **CSS-controlled visibility** based on parent context (sidebar vs. topbar)
- **Accessibility considerations** with proper alt text and aria attributes
- **Asset path management** through Laravel's asset() helper

#### Auth Brand Panel Partial
The auth-brand-panel.blade.php partial creates the authentication experience:
- **Decorative panel** with gradient backgrounds and pattern overlays
- **Brand lockup** combining logo mark and company name
- **Feature showcase** highlighting key system capabilities
- **Responsive design** that hides on smaller screens

**Section sources**
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)

### Vite Build Configuration
- Inputs: app.css, filament admin theme.css, and app.js.
- Integrates Tailwind CSS plugin for processing.
- Configures font loading via Bunny Fonts for Instrument Sans with selected weights.
- Development server runs on port 5174 with strict port enforcement and ignores compiled view files for watching.

Build characteristics:
- Development: Fast refresh and incremental compilation.
- Production: Optimized output through Vite's build process.

```mermaid
flowchart TD
Entry["vite.config.js"] --> Inputs["Define input entries (CSS + JS)"]
Inputs --> Plugins["Enable Laravel Vite Plugin + Tailwind CSS"]
Plugins --> Fonts["Load fonts via bunny('Instrument Sans')"]
Fonts --> Server["Configure dev server (port, watch)"]
Server --> Output["Compiled assets served to Blade"]
```

**Diagram sources**
- [vite.config.js:6-29](file://vite.config.js#L6-L29)

**Section sources**
- [vite.config.js:6-29](file://vite.config.js#L6-L29)
- [package.json:5-15](file://package.json#L5-L15)

### Blade Integration and Global Styles
- The public layout injects compiled CSS and JS via @vite and loads fonts via @fonts.
- Body classes apply Tailwind utilities for layout, colors, typography, and selection styling.
- Navigation and content sections rely heavily on Tailwind utility classes for responsiveness and aesthetics.

```mermaid
sequenceDiagram
participant Blade as "public.blade.php"
participant Vite as "Vite"
participant Browser as "Browser"
Blade->>Vite : @vite(['resources/css/app.css', 'resources/js/app.js'])
Vite-->>Blade : Return asset URLs
Blade-->>Browser : Render <link> and <script> tags
Browser-->>Blade : Apply Tailwind utilities and custom styles
```

**Diagram sources**
- [public.blade.php:12-16](file://resources/views/layouts/public.blade.php#L12-L16)
- [public.blade.php:18-18](file://resources/views/layouts/public.blade.php#L18-L18)

**Section sources**
- [public.blade.php:12-16](file://resources/views/layouts/public.blade.php#L12-L16)
- [public.blade.php:18-18](file://resources/views/layouts/public.blade.php#L18-L18)

## Dependency Analysis
- Tailwind CSS v4 is the core styling engine, processed by Vite.
- Filament theme.css depends on the base Filament theme and extends it with custom overrides.
- **New**: Branding system dependencies include dual-image strategy and CSS-only mode switching.
- Blade templates depend on compiled assets produced by Vite.
- Font loading is handled by the Laravel Vite Plugin's Bunny Fonts integration.

```mermaid
graph LR
TW["Tailwind CSS v4"] --> APP["app.css"]
FIL["Filament Base Theme"] --> THEME["theme.css"]
BRAND["Brand System"] --> THEME
VITE["Vite"] --> APP
VITE --> THEME
BLADE["Blade Layout"] --> ASSETS["Compiled Assets"]
ASSETS --> BROWSER["Browser"]
```

**Diagram sources**
- [app.css:1-11](file://resources/css/app.css#L1-L11)
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)
- [vite.config.js:6-22](file://vite.config.js#L6-L22)
- [public.blade.php:12-16](file://resources/views/layouts/public.blade.php#L12-L16)

**Section sources**
- [app.css:1-11](file://resources/css/app.css#L1-L11)
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)
- [vite.config.js:6-22](file://vite.config.js#L6-L22)
- [public.blade.php:12-16](file://resources/views/layouts/public.blade.php#L12-L16)

## Performance Considerations
- CSS Purging: Tailwind v4 automatically purges unused utilities based on @source directives. Ensure all Blade views and Livewire components are included in scanning paths.
- Lazy Loading: Use Tailwind's responsive utilities to conditionally render components only where needed. Avoid heavy custom CSS that bypasses purging.
- Font Optimization: Load only required font weights via the Bunny Fonts configuration to reduce payload size.
- Build Optimization: Rely on Vite's production build for minification and asset hashing. Keep input entries minimal and avoid unnecessary CSS files.
- **New**: Brand Image Optimization: Use SVG images for logos to ensure crisp rendering at any size while maintaining small file sizes.
- **New**: CSS Class Efficiency: Leverage CSS-only mode switching instead of JavaScript for better performance and reduced bundle size.

## Troubleshooting Guide
- Missing Classes: If Tailwind classes do not appear, verify @source directives include the relevant Blade or Livewire view paths.
- Font Not Loading: Confirm the font name and weights match the Bunny Fonts configuration in Vite.
- Admin Theme Overrides Not Applied: Ensure theme.css imports the base Filament theme and that Vite includes it as an input entry.
- Dev Server Port Conflicts: Adjust the server.port setting if another service uses 5174.
- **New**: Brand Images Not Displaying: Verify that both light and dark variant images exist in the assets directory and that the CSS class names match exactly.
- **New**: Logo Mode Switching Issues: Check that the parent container has the correct class (e.g., `.fi-sidebar` for sidebar context) and that the appropriate image variant is visible.
- **New**: Auth Panel Not Showing: Ensure the screen width is at least 1024px since the auth brand panel is hidden on smaller devices.

**Section sources**
- [app.css:3-5](file://resources/css/app.css#L3-L5)
- [vite.config.js:15-19](file://vite.config.js#L15-L19)
- [vite.config.js:23-29](file://vite.config.js#L23-L29)
- [theme.css:1-784](file://resources/css/filament/admin/theme.css#L1-L784)
- [brand-logo.blade.php:1-20](file://resources/views/filament/partials/brand-logo.blade.php#L1-L20)
- [auth-brand-panel.blade.php:1-31](file://resources/views/filament/partials/auth-brand-panel.blade.php#L1-L31)

## Conclusion
The project adopts a modern, utility-first styling approach powered by Tailwind CSS v4 and Vite. The public interface relies on Tailwind utilities and a minimal custom theme, while the Filament admin panel is extensively customized via theme.css with **a comprehensive branding system**. The build pipeline ensures efficient compilation, purging, and font loading. The new branding implementation provides consistent visual identity across all interface contexts with responsive design and dark/light mode support. Following the guidelines for adding styles, maintaining consistency, and optimizing performance will keep the codebase clean and fast.