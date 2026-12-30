# CollectiveAccess Providence Theme: `ui-redesign`

An accessible, mobile-responsive backend theme for **CollectiveAccess Providence 2.0+** featuring **University of Winnipeg** institutional branding tokens, a `1rem` typography floor, touch-friendly controls, clean single-column editor forms, and WCAG 2.2 AA/AAA contrast — with **zero edits to upstream `themes/default/`, `app/`, or `assets/ca/` files**.

## Architecture

- **Standalone Git Repository:** Lives inside `themes/ui-redesign/` (ignored by `/themes/*` in Providence's `.gitignore`), so it stays active across Providence branch switches and can be managed independently.
  - To keep it outside the Providence repo and symlink it instead:
    ```bash
    mv themes/ui-redesign /path/to/providence-theme-ui-redesign
    ln -s /path/to/providence-theme-ui-redesign themes/ui-redesign
    ```
- **Fallback Inheritance:** CollectiveAccess checks `themes/ui-redesign/` first and automatically falls back to `themes/default/` for every un-overridden view, CSS file, or graphic.
- **CSS-First Customization:** Most visual changes live in `css/tokens.css` and `css/local.css` (loaded after `base.css` with automatic `filemtime` cache-busting query strings in `pageHeader.php`). Minimal JavaScript is used only where CSS alone cannot achieve the behavior (mobile submenu toggling, inline help text extraction, non-`field-sizing` textarea auto-resize, and conditional "Add" button visibility).

## File Inventory

| Path | Purpose |
| :--- | :--- |
| `themeInfo.conf` | Registers the theme (`code = ui-redesign`, `name = UWinnipeg Responsive Theme`) in CollectiveAccess Preferences. |
| `css/tokens.css` | Centralized CSS custom properties for brand palette, semantic neutrals, typography scale, spacing, radii, shadows, layout widths, and focus rings. |
| `css/local.css` | Main theme overrides loaded after `themes/default/css/base.css`. |
| `css/login.css` | Responsive, centered card styling shared by the login, logged-out, and auth error pages. |
| `css/error.css` | Responsive card layout for fatal and configuration error pages using `tokens.css` variables. |
| `graphics/logos/` | Official UWinnipeg horizontal (`uw-logo-horiz-rgb-black.png`) and stacked (`uw-logo-centre-stack-rgb-black.png`) logos. |
| `views/pageFormat/pageHeader.php` | HTML5 doctype, viewport meta, skip link, automatic `filemtime` cache-busting for `tokens.css` and `local.css`, removes legacy `<div align="center">`. |
| `views/pageFormat/menuBar.php` | Responsive top nav with UWinnipeg logo, compact `34px` quick search, accessible mobile menu toggle (`#caMobileNavToggle`), and tap-to-toggle mobile submenus. |
| `views/pageFormat/sideBar.php` | Moves editor screen links to top horizontal tabs (`#caEditorScreenTabs`), upgrades inspector thumbnails from `preview170` to `medium` (`400×400`), guards `caResizeSideNav()` on mobile, and supports the mobile drawer backdrop. |
| `views/pageFormat/pageFooter.php` | Removes inline footer colour; adds inline help-text rendering, non-`field-sizing` textarea auto-resize fallback, and conditional hiding of empty-bundle "Add ..." buttons. |
| `views/find/Results/ca_objects_results_full_html.php` | Full object list view with centered titles, native `400×400` `medium` thumbnails, and a responsive 30/70 metadata table (collapsing to inline `Label: Value` rows on tablet/mobile) that hides empty values. |
| `views/find/Results/ca_objects_results_thumbnail_html.php` | Thumbnail grid view using `medium` (`400×400`) derivatives and readable captions. |
| `views/system/login_html.php` | Accessible, UWinnipeg-branded HTML5 login screen. |
| `views/system/login_verify_html.php` | Matching UWinnipeg-branded HTML5 two-factor verification code screen (`system/auth/Verify`). |
| `views/system/logged_out_html.php` | Matching UWinnipeg-branded HTML5 logged-out screen with styled "Login again" button (`a.ca-login-submit-btn`). |
| `views/system/preferences_mfa_html.php` | Overrides MFA setup/management screen to render a single control box at the bottom and reflect mandatory 2FA when `mfa_required = 1`. |
| `views/system/fatal_error_html.php` | Theme-styled HTML5 fatal error page preserving debug stack trace when `__CA_ENABLE_DEBUG_OUTPUT__` or `__CA_STACKTRACE_ON_EXCEPTION__` is enabled. |
| `views/system/auth_error_html.php` | Matching UWinnipeg-branded HTML5 authentication error screen. |
| `views/system/configuration_error_html.php` | Theme-styled HTML5 configuration error page using `error.css`. |
| `views/system/error_html.php` | Inline error notification fragment rendered inside the main layout. |

## Design Tokens (`css/tokens.css`)

Official University of Winnipeg palette (`https://www.uwinnipeg.ca/branding/colours.html`):

| Token | Pantone | Hex | Usage |
| :--- | :--- | :--- | :--- |
| `--uw-red` | Pantone 1788C | `#e71c31` | Brand accent bar, active indicators, focus glow |
| `--uw-red-bright` | Pantone 2035C | `#da001b` | Hover / high-emphasis accent |
| `--uw-red-dark` | Pantone 7427C | `#9b172e` | Accessible links, primary actions, active nav/tab text (~7.2:1 on white) |
| `--uw-black` | Pantone Black C | `#2d2926` | Body text, headings, strong borders (~14.5:1 on white) |
| `--uw-white` | White | `#ffffff` | Primary surface & card background |

Key layout & typography defaults:
- **Typography floor:** `--ca-font-size-xs` and `--ca-font-size-sm` are both set to `1rem` (no text below `1rem` across UI chrome, inspector metadata, or editor controls); `--ca-font-size-base: 15px`.
- **Warm neutral scale:** Page background `#f5f4f3`, surfaces `#ffffff` / `#f9f8f7`, borders `#dcd8d5` / `#b8b1ac`, muted text `#5c5652` (≥ 7.0:1 on white).
- **Layout dimensions:** `--ca-topbar-height: 64px`, `--ca-sidebar-width: 380px` (`400px` at `min-width: 1280px`), `--ca-content-max-width: 1440px`, `--ca-tap-target: 40px`.

## Summary of Modifications from `themes/default/`

### 1. Page Shell, Navigation & Responsiveness
- Replaced fixed `1000px` / `744px` / `211px` layout widths with a fluid Flexbox shell (`#main`) capped at `1440px`.
- Unstuck the top navigation bar so it scrolls away naturally with content; added a clean mobile hamburger drawer (`#caMobileNavToggle`) with click-to-toggle submenus (removing reliance on Superfish hover/animation on touch devices).
- Fixed footer wrapping on mobile by overriding `base.css`'s hardcoded `width: 784px` on `#footer div`, and styled `#footer` with a white background.
- Fixed horizontal overflow on browse/search panels and `input#BasicSearchInput` (`size="80"` in core markup).
- Added consistent high-contrast keyboard focus styling (`:focus-visible`) and unclipped inset+outer focus rings on form inputs.
- Overrode hardcoded `8px–13px` font sizes across `base.css` and inline PHP/JS output (including `.setTools`, `.batchTools`, `.inspectorChangeDateList`, `.caHistoryTrackingIconText`, `.roundedRel`, and relationship/sort controls).

### 2. Editor Screen Tabs & Sticky Inspector Sidebar
- **Horizontal screen tabs:** On editor routes (`editor/*`), `sideBar.php` moves the screen links (*Basic Info*, *Artwork Enriched*, etc.) out of `#leftNav` into `<nav id="caEditorScreenTabs">` directly above the form, styled as a horizontal tab strip with a `--ca-brand-primary` active underline (horizontally scrollable on mobile). Non-editor pages keep standard sidebar navigation.
- **Sticky results/inspector panel:** With the screen links moved out, `#leftNav` contains only the compact inspector/results widget (`#widgets`: thumbnail, metadata summary, and prev/next navigation). On desktop (`min-width: 769px`), `#main > div:has(#leftNav)` sticks at `top: var(--ca-space-3)` — scrolling up with the page until it hits the top of the viewport, and scrolling back down to reveal the header.
- **Full-width `medium` thumbnails:** Replaced `caEditorInspector()`'s hardcoded `preview170` (`170px`) thumbnails and `base.css`'s `170px` wrapper locks with the `medium` (`400×400` bounding box) derivative filling `100%` of the sidebar width. Single images preserve natural aspect ratio; multi-image objects use a responsive 1:1 flex carousel with overlaid circular prev/next arrows.

### 3. Clean Single-Column Editor Forms
- Removed card/box background shading around bundles and hid visibility toggler buttons (`caBundleVisibilityManager.toggle`) and collapsed previews for a cleaner white-background form layout with subtle horizontal dividers between fields.
- Kept labels and inputs on alternating lines, flush left, with empty `span.formLabelError:empty` hidden so repeating inputs align evenly with their labels.
- Extracted hover tooltip descriptions (`span.formLabelText[title]`) into inline Bootstrap-style muted grey help text (`.ca-field-help`) positioned directly below the last input and above the **Add** button.
- Compacted **Sort using** dropdowns inside relationship bundles and hid empty `.bundleSubLabel` containers (preventing stray grey bands under empty fields like *Source* and *Depositor*).
- Stacked sub-element labels above inputs (e.g., *Alternate Object Name → Type*).
- Replaced multi-column container tables (e.g., *Measurements*, *Condition*) with a left-aligned, top-aligned responsive CSS Grid (`repeat(auto-fit, minmax(min(100%, 160px), 1fr))`) that stacks cleanly on mobile.
- Styled **Delete** buttons as borderless circular `×` controls aligned to the right of their input (even on mobile), turning `--ca-danger` with a soft red circle on hover.
- Styled **Add ...** buttons as subtle muted-grey compact buttons whose clickable area is strictly confined to the button (`width: auto; max-width: fit-content`), and **hid them until the bundle contains at least one value** (either existing saved data or user input, while ignoring default sub-element `<select>` values like `Units`/`Type`/`Locale`).
- Forced normal font weight on hierarchical elements (e.g., Chenhall Nomenclature) to prevent `.bundleLabel { font-weight: bold }` inheritance.

### 4. Auto-Expanding Textareas & Rich-Text Editors
- **Plain-text `<textarea>`:** Uses native `field-sizing: content` with `height: auto !important` inside `@supports (field-sizing: content)` (beating inline pixel heights from `caHTMLTextInput()`), `overflow-y: hidden !important`, `resize: none !important`, and `min-height: 4.5rem`. Includes a JS fallback in `pageFooter.php` for browsers without `field-sizing` support (e.g., Firefox) that resizes on load, `input`/`change`/`focus`, and debounced window resize using `setProperty('height', …, 'important')`.
- **Rich-text editors (Quill.js & CKEditor 5):** Overrides fixed heights and `overflow-y: auto` from `TextAttributeValue.php` with `height: auto !important; max-height: none !important; overflow-y: visible !important;` (`min-height: 4.5rem`) so content expands and shrinks without scrollbars.
- **CKEditor 5 toolbar & typography:** Keeps toolbar controls (including **Source** and **Remove Format**) on a single compact top row on desktop (wrapping at `<= 768px`), hides the **Source** button text label while keeping its icon/tooltip/ARIA label, and matches editor content font family, size, line height, and colour to the site tokens.

### 5. Find, Browse & Authentication Views
- **Object list & thumbnail views:** Use `medium` (`400×400`) derivatives with centered titles, full-width light-grey image containers, no placeholder graphic, and a 30/70 metadata table hiding empty fields. On tablet and mobile (`<= 1024px`), metadata rows collapse into compact inline `Heading: value` lines separated by horizontal borders. Trailing margin on description paragraphs is removed.
- **Pagination bar (`.searchNav`):** Centered Flexbox layout with `1rem` text and styled prev/next buttons.
- **Login & logged-out views:** Branded UWinnipeg HTML5 screens using the stacked logo and shared `css/login.css` card styling.

## Key Implementation Notes & Gotchas

- **Inspector override location:** Overriding `views/editor/objects/widget_object_info_html.php` in the theme was not picked up by `ObjectEditorController::info()`. Transforming `$vs_widgets` directly in `views/pageFormat/sideBar.php` works reliably across all editors.
- **Sticky sidebar selector & overflow:** `sideBar.php` renders a `<script>` tag before the `<div>` wrapping `<aside id="leftNav">`. Use `#main > div:has(#leftNav)` (never `:first-child:has(#leftNav)`), and use `overflow-x: clip !important;` (not `hidden`) on `html, body` so `position: sticky` continues to work.
- **Add button hit area:** CollectiveAccess's `ca.genericbundle.js` attaches `addToBundle()` to the outer `<div class="caAddItemButton">`, so keeping it `display: inline-block; max-width: fit-content;` prevents accidental blank row creation when clicking whitespace beside the button.
- **Conditional Add button visibility:** The `.ca-add-hidden` class is toggled via JS in `pageFooter.php`, so buttons remain accessible if JavaScript fails to load.
- **Focus ring vs. flush-left alignment:** `.labelInfo` and `.labelInfo.repeatingItem` use `padding: 3px; margin-left: -3px; margin-right: -3px; width: calc(100% + 6px);` so outer focus shadows aren't clipped while inputs stay flush left with their labels.

## Installation & Activation

1. **Per-user test:** Log in → *Preferences* → *User interface theme* → select **UWinnipeg Responsive Theme** (`ui-redesign`).
2. **Global default (including login screen):** In `app/conf/local/app.conf`, set:
   ```ini
   theme = ui-redesign
   ```
3. **Fatal & configuration error pages (`setup.php`):** CollectiveAccess's `fatalErrorHtmlView()` and `caGetThemeUrlPath()` read `__CA_THEME_DIR__` / `__CA_THEME_URL__` before the `View` layer loads `app.conf`. In `setup.php` (on Docker, `/mnt/nvme/providence/dev/config/setup.php`), set:
   ```php
   if (!defined("__CA_THEME__")) {
       define("__CA_THEME__", "ui-redesign");
   }
   ```
   *(Or update `$_CA_THEMES_BY_DEVICE` in `setup.php` if already defined there.)*
4. **Mandatory email verification & MFA (`authentication.conf`):** The theme styles the login verification, email verification, and MFA enrollment screens cleanly on its own (hiding editor tabs/sidebars on auth workflow routes and rendering a single bottom control box on `EditMFAPrefs`). To make 2FA and email verification **mandatory**, install the standalone `authEnforcement` plugin in `app/plugins/authEnforcement/` and add the following to `app/conf/local/authentication.conf` (in addition to SMTP settings and `__CA_MFA_ENCRYPTION_KEY__`):
   ```ini
   mfa_enabled = 1
   mfa_email_fallback = 1
   mfa_required = 1
   email_verification_required = 1
   ```
   When `mfa_required = 1`, `preferences_mfa_html.php` hides the **Disable two-factor authentication** button and updates the screen text to indicate 2FA is required; the plugin blocks `system/Preferences/MFADisable` server-side.
5. **Clearing caches after view/config changes:**
   ```bash
   cd /mnt/nvme/providence && sudo docker compose exec -u www-data providence-dev php support/bin/caUtils clear-caches
   ```
   *(CSS edits bust cache automatically via `?v=<filemtime>` in `pageHeader.php`; use a hard refresh if needed.)*

## License

GPL-3.0 (compatible with CollectiveAccess Providence).
