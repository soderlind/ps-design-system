# Design System: Twenty Twenty-Four
DesignSystemVersion: 1.0
GeneratedAt: 2026-02-04T14:17:18+00:00
Source: WordPress theme analysis (full-system)
ConfidenceSummary:
- Tokens: high
- Components: high
- Layout: medium

---

## 0. Guardrails (for AI consumers)
- Do not invent token values. If something is missing, write `unknown` and add it to **Recommendations**.
- Prefer semantic token usage (e.g., `color.text`) over raw scale tokens unless specified.
- Maintain accessibility rules (focus visible, contrast targets).

---

## 1. Brand & Voice
Personality: unknown
Tone:
- Clean
- Editorial
Content/UX principles:
- Accessibility first
- Flexible for block-based layouts

---

## 2. Design Tokens (canonical)

### 2.1 Color
Base scale (optional):
- color.gray.50: unknown
- color.gray.100: unknown
Semantic roles:
- color.background: #f9f9f9
- color.surface: unknown
- color.text: #111111
- color.muted: unknown
- color.primary: #d8613c
- color.primaryHover: unknown
- color.secondary: unknown
- color.border: unknown
- color.focusRing: unknown

Rules:
- Default background uses `color.background`
- Cards/panels use `color.surface`
- Body text uses `color.text`, secondary text uses `color.muted`

### 2.2 Typography
Font families:
- font.family.sans: var(--wp--preset--font-family--body)
- font.family.serif: Iowan Old Style, Apple Garamond, Baskerville, Times New Roman, Droid Serif, Times, Source Serif Pro, serif, Apple Color Emoji, Segoe UI Emoji, Segoe UI Symbol
- font.family.mono: unknown

Type scale:
- font.size.1: 0.9rem
- font.size.2: 1.05rem
- font.size.3: 1.85rem
- font.size.4: 2.5rem
- font.size.5: 3.27rem
- font.size.6: unknown

Weights:
- font.weight.regular: 400
- font.weight.medium: unknown
- font.weight.semibold: unknown
- font.weight.bold: unknown

Line heights:
- lineHeight.body: unknown
- lineHeight.heading: unknown

Text styles (portable):
- textStyle.body:
  - fontFamily: font.family.sans
  - fontSize: font.size.2
  - lineHeight: lineHeight.body
- textStyle.h1:
  - fontFamily: font.family.sans
  - fontSize: font.size.5
  - fontWeight: font.weight.regular
  - lineHeight: lineHeight.heading
(Repeat for h2–h6, small, caption as needed.)

### 2.3 Spacing
Scale:
- space.1: 1rem
- space.2: unknown
- space.3: unknown
- space.4: unknown
- space.5: unknown
- space.6: unknown
- space.7: unknown

Guidelines:
- Use smaller steps (1–3) inside components
- Use larger steps (5–7) between sections

### 2.4 Radius, Shadow, Border
Radius:
- radius.sm: var(--wp--preset--spacing--20)
- radius.md: 100px
- radius.lg: .33rem

Shadow:
- shadow.1: unknown
- shadow.2: unknown

Border:
- border.default: 0 0 1px 0
- border.focus: unknown

### 2.5 Breakpoints
- bp.sm: unknown
- bp.md: unknown
- bp.lg: unknown
- bp.xl: unknown

---

## 3. Components (portable specs)

> Format rules: each component MUST define variants, anatomy, states, and token references.

### 3.1 Button
Variants: primary, secondary, ghost
Anatomy: container, label, iconLeft?, iconRight?, spinner?
States: default, hover, active, focus, disabled, loading

Primary:
- background: {color.primary}
- text: {color.background}
- paddingX: {space.1}
- paddingY: unknown
- radius: {radius.sm}
- focusRing: unknown
Secondary:
- background: transparent
- border: 1px unknown
- text: {color.text}
Ghost:
- background: transparent
- text: {color.primary}

Interaction:
- Only one primary button per view when possible
- Hover must increase contrast/affordance without layout shift

### 3.2 Input
Variants: default, error, success (if present)
Anatomy: field, label, helperText, icon?, errorText?
States: default, hover, focus, disabled, invalid

Default:
- height: 44px
- paddingX: unknown
- radius: {radius.sm}
- border: 1px unknown
- text: {color.text}
- placeholder: unknown
Focus:
- ring: unknown

### 3.3 Card
Variants: default, elevated (if present)
Default:
- background: unknown
- border: 1px unknown
- radius: {radius.md}
- padding: unknown
Elevated:
- shadow: unknown

---

## 4. Layout & Patterns
Max content width: 620px
Grid: unknown
Section spacing: unknown
Navigation pattern: unknown

---

## 5. Accessibility
Contrast targets:
- Body text: 4.5:1
- Large text: 3:1
Focus visible:
- Required for all interactive elements
Touch targets:
- Minimum 44px recommended

---

## 6. Recommendations (only if missing/uncertain)
- Missing token: color.surface, color.muted, color.primaryHover, color.secondary, color.border, color.focusRing, font.family.mono, font.weight.medium, font.weight.semibold, font.weight.bold, lineHeight.body, lineHeight.heading, font.size.6, space.2–space.7, shadow.1, shadow.2, border.focus, all breakpoints, grid, section spacing, navigation pattern, input paddings, card paddings/background/border/shadow.
- Improvement: Add explicit semantic tokens for muted text, surface, border, focusRing, and spacing scale. Extract breakpoints and grid definitions for responsive layout.

---

## 7. WordPress Mapping (optional)
Theme: twentytwentyfour
- .wp-block-button__link => Button/primary
- .wp-block-navigation a => NavLink
- Block styles:
  - unknown