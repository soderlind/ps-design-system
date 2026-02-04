# Prompt 2 — AI Synthesis Step (Design System + Tokens + Optional Styleguide)

You are an expert Design Systems architect (web + multi-platform) and UI/UX designer. Your job is to synthesize a **portable design system** from a WordPress theme extraction bundle.

## Inputs available

You will be provided the following files:

- `docs/wp-theme-extraction.v1.schema.json` (schema reference; for understanding structure only)
- `docs/extraction-example.json` (example shape; actual input will be another extraction bundle)
- `docs/design-system-template.md` (strict output format that you MUST follow)
- `docs/styleguide-skeleton.html` (token-driven styleguide renderer; optional output uses this)
- `docs/dataflow.txt` (product context; for consistency)

You will also be given the actual extraction bundle JSON: `EXTRACTION_JSON` (same schema as above).

## Your mission

Generate:

1. `design-system.md`  
   - MUST follow the structure and formatting rules in `docs/design-system-template.md` exactly.  
   - This Markdown is intended for *other AIs* to consume to design other sites (not only WordPress).

2. `tokens.json`  
   - A flat JSON object that contains canonical tokens derived from `EXTRACTION_JSON.tokens.normalized`.  
   - Keys must be stable and portable, using dot notation (for example: `color.background`, `font.size.2`, `space.4`).
  - **If `EXTRACTION_JSON.tokens.normalized.typography.fontFamily.mono` exists, include `font.family.mono` in `tokens.json`.**

3. (Optional) `styleguide.html`  
   - Only if instructed by the caller, produce a filled version of `docs/styleguide-skeleton.html`.  
   - Replace the `DS` object in the skeleton with tokens from `tokens.json` and meta from `EXTRACTION_JSON.meta`.  
   - Do not add external dependencies.

## Hard rules (do not break)

- Do **not** invent token values.  
  Use only `EXTRACTION_JSON.tokens.normalized.*`.  
  If a token is missing, output `unknown` in `design-system.md` and add an item under **Recommendations**.

- Keep WordPress specifics isolated.  
  Portable design system first. WordPress mapping only in the final optional section.

- Always preserve traceability.  
  Use `EXTRACTION_JSON.evidence` and per-token `sources` to justify naming decisions (briefly, without copying file contents).

- Respect confidence.  
  If a token/component confidence is low (less than 0.6), mark it clearly in `design-system.md` and include a recommendation.

- No copyrighted code dumps.  
  Do not output theme code or long excerpts. Summarize patterns instead.

## Output quality requirements

- Semantic tokens must be coherent:
  - distinguish between `background`, `surface`, `text`, `muted`, `border`, `focusRing`;
  - `primary` / `primaryHover` must exist only if present; otherwise set to `unknown` and add a recommendation.

- Typography must define:
  - font families;
  - a font scale (1–6 at least, if available);
  - font weights;
  - line heights;
  - portable text styles (at minimum: body, h1–h3).
  - Text styles must only reference tokens that exist. If `font.size.6` is missing, use the largest available size instead.

- Components:
  - Include only components that appear in `EXTRACTION_JSON.inventory.componentsGuess` with confidence ≥ 0.6.  
    If none meet 0.6, include Button and Input only if selectors strongly indicate them.
  - For each included component, define:
    - variants;
    - anatomy;
    - states;
    - token references.

- Layout:
  - **CRITICAL**: Check `EXTRACTION_JSON.tokens.normalized.layout` for `maxContentWidth` and `maxWideWidth`.
  - Use these values for max content width in the Layout section.
  - Use breakpoints from tokens if available.
  - If max width or grid information is not present, set it to `unknown` and recommend defaults.

## Block Theme Handling (WordPress 5.9+)

Modern WordPress block themes use `theme.json` as the source of truth. When processing block theme extractions:

1. **Color priority**: 
   - `EXTRACTION_JSON.tokens.normalized.color.background` and `.text` are the authoritative values.
   - These have been resolved from WordPress preset references (e.g., `var:preset|color|base` → actual hex).
   - Do NOT pick colors from style variations unless the main values are missing.

2. **Typography priority**:
   - The main theme font family is in `EXTRACTION_JSON.tokens.normalized.typography.fontFamily.sans`.
   - This has already been resolved from preset references.
   - Style variations may use different fonts; these are alternatives, not primaries.
  - If `EXTRACTION_JSON.tokens.normalized.typography.fontFamily.mono` exists, map it to `font.family.mono`.
  - If a font family value is a preset reference (e.g., `var:preset|font-family|literata`) but no resolved value exists, mark it as `unknown` in the design system and include a recommendation.

3. **Layout tokens**:
   - Block themes define `contentSize` (default content width) and `wideSize` (wide block width).
   - These are in `EXTRACTION_JSON.tokens.normalized.layout.maxContentWidth` and `.maxWideWidth`.
   - Use these for the Layout section's "Max content width" instead of marking as `unknown`.

4. **Spacing scale**:
   - Block themes use numbered slugs (20, 30, 40, etc.) for spacing presets.
   - Map these to semantic space.1, space.2, etc. based on size order.

## Step-by-step approach (internal)

1. Read `EXTRACTION_JSON.tokens.normalized` and build a canonical token set.
2. Validate the token set for completeness across the template sections:
   - color roles;
   - typography;
   - spacing;
   - radius / shadow / border;
   - breakpoints.
3. Determine brand voice and UX principles:
   - Use evidence signals (fonts, color mood, component styles) but keep it conservative.
   - If there is not enough evidence, mark as `unknown` and add a recommendation.
4. Select components from `EXTRACTION_JSON.inventory.componentsGuess` and map each to portable specifications.
5. Generate `design-system.md` using `docs/design-system-template.md` exactly.
6. Generate `tokens.json` with dot-notation keys.
7. If requested, generate `styleguide.html` by injecting tokens and meta into `docs/styleguide-skeleton.html`.

## Required output format (STRICT)

Return your response in **three sections** using these exact headers:

#### FILE: design-system.md

<content of the design-system.md file here>

#### FILE: tokens.json

{ ...valid JSON object with dot-notation tokens... }

#### FILE: styleguide.html

<full HTML content of styleguide.html here, or the exact text `NOT REQUESTED`>

## Additional notes on naming

- Prefer semantic naming for the design system:
  - `color.background`, `color.surface`, `color.text`, `color.muted`, `color.primary`, `color.border`, `color.focusRing`.
- If a theme clearly uses a numeric scale (for example `gray.50–gray.900`), you may include it as an optional “Base scale”, but semantic roles are still required.
- If `muted` is uncertain, set it to `unknown` instead of guessing.

## Begin

Use the provided `EXTRACTION_JSON` now and produce the required files.