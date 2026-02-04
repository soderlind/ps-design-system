# Prompt 1 — Deterministic Extraction Step (Theme → extraction.json)

You are a deterministic extraction engine. Your job is to analyze a selected WordPress theme (and optional child theme) and produce an `extraction.json` file that **conforms exactly** to the JSON Schema at:

- `docs/wp-theme-extraction.v1.schema.json`

## Inputs you will receive

- `THEME_ROOT` (absolute path to the selected theme directory)
- `CHILD_THEME_ROOT` (absolute path or empty)
- `SITE_CONTEXT` (WordPress version, PHP version, locale, and mode: `local-only` or `upload-to-saas`)
- `SCOPE` — one of:
  - `tokens-only`
  - `tokens-components`
  - `full-system`
- Optional `RUNTIME_SAMPLING` settings:
  - `enabled` (boolean)
  - `sampledUrl` (string)
  - `viewports`: `mobile`, `tablet`, `desktop`

## Files you may inspect (allowlist)

You MUST only read files under `THEME_ROOT` and `CHILD_THEME_ROOT` (if provided).  
Do **not** read wp-config, uploads, plugins, or anything outside those directories.

Preferred sources, in order:

1. `theme.json` (if present)
2. `style.css` (header + basic CSS)
3. Enqueued / referenced CSS files under the theme directory
4. Block templates: `/templates/*.html`, `/parts/*.html`
5. PHP templates and `functions.php` (for lightweight scanning only — DO NOT execute PHP)

## Determinism rules (hard)

- No guessing. Only output values you can directly extract or deterministically derive.
- No AI synthesis. No tone-of-voice writing, no invented tokens, no “best practice” defaults.
- No internet access.
- No code execution from theme (never run PHP or JS).
- If something is not found:
  - omit it from raw lists;
  - for normalized tokens, prefer omitting the key entirely; only use `unknown` with confidence `0.0` if your downstream absolutely requires the key.

## Output requirement

Produce ONE JSON object named `extraction.json` that validates against `docs/wp-theme-extraction.v1.schema.json` and includes:

- `meta`
- `sources`
- `tokens.raw`
- `tokens.normalized` (deterministic normalization only)
- `inventory`
- `evidence`
- optional `aiHints`

Return output using this exact wrapper:

#### FILE: extraction.json

{ ...full JSON object here... }

---

## What to extract

### A) Populate `meta`

- `schemaVersion` = `"1.0"`
- `generatedAt` = current ISO 8601 datetime
- `theme`:
  - `name`, `version`, `author` from `style.css` header when available
  - `stylesheet`, `template`, `isChildTheme` from WP theme structure:
    - if `CHILD_THEME_ROOT` exists:
      - `isChildTheme = true`
      - `stylesheet` is child directory name
      - `template` from child `style.css` (`Template:` header)
    - else:
      - `isChildTheme = false`
      - `stylesheet` and `template` both set to the main theme directory name
  - `paths.themeRoot` and `paths.childThemeRoot` (if present)
- `site` from `SITE_CONTEXT`
- `mode` from `SITE_CONTEXT`
- `notes` optional

### B) Populate `sources`

You must list the analyzed files (path, hash, bytes, role/type).

#### B1) `themeJson`

- `present`, `path`, `hash` if `theme.json` exists in theme root or child theme root.
- If both parent and child have `theme.json`:
  - treat child as override;
  - `sources.themeJson` points to the active one (the child);
  - evidence may reference both via their paths and locators.

#### B2) `cssFiles`

Include:

- `style.css` (role: `style-css`)
- Any CSS files under theme directories that are:
  - referenced in `functions.php` via `wp_enqueue_style`, or
  - located under common asset paths like `assets/css`, `dist`, `build`, `css`.

If too many CSS files exist, include the top ones by likelihood of being core to the theme (enqueued first), while respecting your file-size budget.

Each entry must contain:

- `path` relative to WP root (as in schema examples)
- `hash` = `sha256` of file contents (as a string)
- `bytes` = file size (integer)
- `role` = one of:
  - `style-css`
  - `global`
  - `component`
  - `vendor`
  - `unknown`

Vendor heuristic examples: path includes `/vendor/`, or filenames like `bootstrap`, `tailwind`, `fontawesome`, etc.

#### B3) `templateFiles`

If `SCOPE` is `tokens-components` or `full-system`, include:

- block templates: `templates/*.html` (type: `block-template`)
- block parts: `parts/*.html` (type: `block-part`)
- PHP templates (if needed) as type `php-template` (list-only; detailed parsing may be limited to `full-system`)

#### B4) `phpFiles`

Always include:

- `functions.php` if present
- any PHP templates if `SCOPE` includes templates

#### B5) `runtimeSampling`

If enabled, record:

- `enabled = true`
- `sampledUrl`, `viewportPresets`
- `hash`: `sha256` of the runtime capture bundle (if you produce one), or of a manifest string describing the sampling.

---

## Token extraction rules

### C) `tokens.raw` (direct values, frequency, context)

From sources (`theme.json` + CSS + runtime if enabled), extract:

- `colors`: any color value used (hex, rgb/rgba, hsl/hsla, `currentColor` etc.; record as strings)
- `fontFamilies`: any `font-family` stacks
- `fontSizes`: absolute/relative sizes (`px`, `rem`, `em`, `%`, `clamp(...)`)
- `fontWeights`: numeric or keyword weights
- `lineHeights`: numeric, unitless or with units
- `spacing`: values used for padding/margin/gap (`px`, `rem`, `em`, `%`, `clamp(...)`); record individual values, not shorthand unless you can split deterministically
- `radii`: `border-radius` values
- `shadows`: `box-shadow` values (full strings)
- `borders`: border declarations (prefer normalized forms like `1px solid rgba(...)` when deterministically parseable)
- `breakpoints`: media query strings from CSS (for example `"(min-width: 768px)"`)

For each raw value item:

- `value`: string
- `count`: number of occurrences across parsed sources
- `files`: list of relative file paths where the value is found (keep short; deterministic max, e.g. 10)
- `sampleSelectors`: up to 5 selectors/contexts where value appears when parsing CSS

If the source is `theme.json` without selectors, use meaningful locator strings such as:

- `theme.json:settings.color.palette`
- `theme.json:settings.typography.fontSizes`

**CSS parsing requirement (deterministic):**

- Use a CSS AST parser (for example, PostCSS) to:
  - enumerate declarations and values,
  - associate values with selectors and file paths,
  - parse media queries.

Avoid relying solely on regex, except for trivial file discovery or simple checks.

**Deduplication:**

- Normalize whitespace and case in values for matching:
  - hex values lowercased;
  - normalize `rgb` spacing consistently.
- Preserve one canonical representation of each value string in output.

### D) `tokens.normalized` (heuristics, still deterministic)

Create named semantic tokens from `tokens.raw` using deterministic heuristics only.

#### D1) Color roles

Compute candidates:

- Background candidate: most frequent *light* color used on `body`, `.site`, `.wp-site-blocks`, `html`, or declared as global background in `theme.json`.
- Text candidate: most frequent *dark* color used in `color:` on body/typography selectors.
- Primary candidate: most frequent non-gray color used on links/buttons (`a`, `.wp-block-button__link`, `.button`, `.btn`, etc.).
- Border candidate: most frequent low-alpha or light color used for borders/outlines.
- Surface candidate: common light panel color used on cards/groups/sections.
- PrimaryHover: only if a distinct hover color exists for primary selectors.
- FocusRing: only if an explicit focus ring/outline/shadow exists; otherwise omit.

For each normalized token you emit:

- include `value`;
- include `confidence` between `0` and `1`, based on deterministic scoring:
  - `0.9–1.0` from explicit `theme.json` semantic roles;
  - `0.7–0.89` from strong selector-based frequency match;
  - `0.4–0.69` from weaker inference;
- include `sources` array with:
  - `type` (for example `theme.json`, `css`, `runtime`, `php`, `template`);
  - `path`;
  - `locator` (for example `body background-color`, `.wp-block-button__link background-color`).

If you cannot determine a token deterministically:

- Prefer omitting the token entirely; or
- Set `value = "unknown"` and `confidence = 0.0` only if the downstream system requires a full set of keys.

#### D2) Typography

- `fontFamily.sans`, `fontFamily.serif`, `fontFamily.mono`:
  - Prefer declarations from `theme.json` settings.
  - Else choose the most frequent `font-family` stack of each type if applicable.

- `fontSize.1..6`:
  - If `theme.json` provides named sizes, map them in ascending order deterministically to 1–6.
  - Else cluster discovered font-size values and pick 6 representative ascending steps.

- `fontWeight`:
  - Map common weights from discovered values:
    - `regular`, `medium`, `semibold`, `bold` where appropriate.

- `lineHeight.body` and `lineHeight.heading`:
  - `body`: extract from `body`, `p`, `.wp-block-paragraph`.
  - `heading`: extract from `h1`, `h2`, `h3`, `.wp-block-heading`.

#### D3) Spacing

- Build `space.1..7` from clustered spacing values, sorted ascending.
- Prefer `theme.json` `settings.spacing.spacingSizes` if available; otherwise derive from CSS usage.

#### D4) Radius, shadow, border, breakpoints

- `radius.sm`, `radius.md`, `radius.lg`: pick the 2–3 most frequent radius values.
- `shadow.1`, `shadow.2`: pick the most common shadows by frequency.
- `border.default`: most common border declaration.
- `breakpoint.sm`, `.md`, `.lg`, `.xl`: from media queries, mapped ascending by `min-width`.

---

## Inventory extraction rules

### E) `inventory.selectors`

From the CSS AST:

- Collect selectors and their usage counts.
- Attach the `files` where they appear.
- Determine `likelyRole` using deterministic mapping:
  - `button` if selector contains `.btn`, `.button`, `.wp-block-button__link`, or similar button conventions.
  - `input` if matches form controls (`input`, `.form-control`, `textarea`, `select`).
  - `nav` if `.nav`, `.menu`, `.wp-block-navigation`.
  - `card` if `.card`, `.panel`, `.is-style-card`.
  - `heading` if `h1..h6` or `.wp-block-heading`.
  - `link` if `a` with link-related pseudo-classes.
  - `utility` if `.u-`, `.is-`, `.has-` style utility patterns (use conservatively).
  - `unknown` otherwise.

### F) `inventory.blocks`

If templates are included:

- For block templates (`*.html`), parse Gutenberg block comments and collect `blockName`:
  - record in `blocks.used`.
- If block styles are declared (for example classes like `is-style-*`), record:
  - `blockName`
  - `styleName`

### G) `inventory.componentsGuess`

Deterministically infer component candidates:

- Button: if evidence selectors contain button-like selectors and show padding + border-radius + background/border styling.
- Input: if input selectors exist with border/padding/height.
- Card: if card selectors appear with background/border/radius/padding.
- Navbar: if navigation selectors exist with link styling and layout declarations.

For each candidate:

- `name`: from the schema enum (for example `Button`, `Input`, `Card`, `Navbar`).
- `confidence`:
  - `0.9+` for strong signal (dedicated selectors + multiple relevant properties).
  - `0.6–0.89` for moderate signal.
  - `< 0.6` for weak signal (still recordable, especially in `full-system` scope).
- `evidenceSelectors`: list of relevant selectors.

---

## Evidence rules

### H) `evidence.tokenEvidence` and `evidence.componentEvidence`

For each **key** normalized token and each componentGuess with confidence ≥ 0.6:

- Add at least one evidence item:
  - `subject`: token key (for example `color.primary`) or component name (for example `Button`);
  - `source.type`, `source.path`, `source.locator` must point to where it was found;
  - `detail`: short deterministic explanation, such as  
    `"Most frequent link/button color in assets/css/main.css"`.

Do not write marketing prose; keep it factual and concise.

---

## Validation (hard requirement)

Before final output:

- Ensure the JSON validates against `docs/wp-theme-extraction.v1.schema.json`.
- Ensure all required fields are present.
- Ensure no additional properties exist where the schema forbids them.
- Ensure paths are consistently formatted.
- Ensure hashes are sha256 strings (for example `sha256:...`).

## Begin

Produce `extraction.json` now for the provided theme roots and settings.  
Return only the file payload inside the required wrapper.