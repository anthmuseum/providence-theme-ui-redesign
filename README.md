# CollectiveAccess Providence Theme: `ui-redesign`

An accessible, mobile-responsive backend theme for **CollectiveAccess Providence 2.0+** featuring **University of Winnipeg** institutional branding tokens, larger typography, touch-friendly controls, and WCAG 2.2 AA/AAA contrast — with **zero edits to upstream `themes/default/` or `app/` files**.

## Architecture

- **Standalone Git Repository:** Lives inside `themes/ui-redesign/` (already ignored by `/themes/*` in Providence's `.gitignore`), so it stays active across Providence branch switches and can be published independently to GitHub.
  - To keep it outside the Providence repo and symlink it instead:
    ```bash
    mv themes/ui-redesign /path/to/providence-theme-ui-redesign
    ln -s /path/to/providence-theme-ui-redesign themes/ui-redesign
    ```
- **Fallback Inheritance:** CollectiveAccess checks `themes/ui-redesign/` first and automatically falls back to `themes/default/` for every un-overridden view, CSS file, or graphic.
- **Files Included:**
  - `themeInfo.conf` — Registers the theme in CollectiveAccess Preferences (`ui_theme`).
  - `css/tokens.css` — Centralized CSS custom properties (UWinnipeg brand colours, typography scale, spacing, radii, layout dimensions, focus rings). Easy to mirror with Pawtucket2 Bootstrap SCSS variables.
  - `css/local.css` — Responsive Flexbox/Grid shell, scaled typography, accessible controls, and mobile/tablet breakpoints (loaded automatically after `base.css`).
  - `css/login.css` — Modern, centered, responsive login screen matching the brand tokens.
  - `views/pageFormat/pageHeader.php` — HTML5 doctype, loads `tokens.css` & `local.css`, removes legacy `<div align="center">`.
  - `views/pageFormat/menuBar.php` — Removes inline `background-color` styles and adds an accessible mobile menu toggle button.
  - `views/pageFormat/sideBar.php` — Guards `caResizeSideNav()` on mobile viewports and supports collapsible drawer behaviour with a backdrop.
  - `views/pageFormat/pageFooter.php` — Removes inline footer colour and ensures clean mobile wrapping.

## Official UWinnipeg Colour Tokens

From `https://www.uwinnipeg.ca/branding/colours.html`:

| Token | Pantone | Hex | Usage |
| :--- | :--- | :--- | :--- |
| `--uw-red` | Pantone 1788C | `#E71C31` | Brand accent bar, active indicators, icons |
| `--uw-red-bright` | Pantone 2035C | `#DA001B` | Hover / emphasis accents |
| `--uw-red-dark` | Pantone 7427C | `#9B172E` | Accessible links, primary buttons, active nav text (~7.2:1 on white) |
| `--uw-black` | Pantone Black C | `#2D2926` | Body text, headings, strong borders (~14.5:1 on white) |
| `--uw-white` | White | `#FFFFFF` | Primary surface & card background |

## Installation & Activation

1. **Per-user test (recommended first):** Log in → *Preferences* → *User interface theme* → select **UWinnipeg Responsive Theme** (`ui-redesign`).
2. **Global default (including login screen):** In `app/conf/local/app.conf`, set:
   ```ini
   theme = ui-redesign
   ```
3. **Custom UWinnipeg logo:** Place your approved logo file(s) from Marketing & Communications inside `themes/ui-redesign/graphics/logos/` and configure `branding` in `app/conf/local/app.conf`:
   ```ini
   branding = {
       menuBar = {
           src = themes/ui-redesign/graphics/logos/uw-logo.svg,
           width = auto,
           height = 36px,
           alt = _(The University of Winnipeg)
       },
       login = {
           src = themes/ui-redesign/graphics/logos/uw-logo.svg,
           width = 280px,
           height = auto,
           alt = _(The University of Winnipeg)
       }
   }
   ```

## License

GPL-3.0 (compatible with CollectiveAccess Providence).
