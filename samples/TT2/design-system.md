# Design System: Twenty Twenty-Two
DesignSystemVersion: 1.0
GeneratedAt: 2026-02-04T14:21:11+00:00
Source: WordPress theme analysis (full-system)
ConfidenceSummary:
- Tokens: medium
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
- Calm
- Editorial
Content/UX principles:
- Clarity over decoration
- Accessible for all users

---

## 2. Design Tokens (canonical)

### 2.1 Color
Base scale (optional):
- color.gray.50: unknown
- color.gray.100: unknown
Semantic roles:
- color.background: #ffffff
- color.surface: unknown
- color.text: #000000
- color.muted: unknown
- color.primary: #1a4548
- color.primaryHover: unknown
- color.secondary: #ffe2c7
- color.border: unknown
- color.focusRing: unknown

Rules:
- Default background uses `color.background`
- Cards/panels use `color.surface`
- Body text uses `color.text`, secondary text uses `color.muted`

### 2.2 Typography
Font families:
- font.family.sans: var(--wp--preset--font-family--system-font)
- font.family.serif: "Source Serif Pro", serif
- font.family.mono: unknown

Type scale:
- font.size.1: 1rem
- font.size.2: 1.125rem
- font.size.3: 1.75rem
- font.size.4: clamp(1.75rem, 3vw, 2.25rem)
- font.size.5: unknown
- font.size.6: unknown

Weights:
- font.weight.regular: 400
- font.weight.medium: unknown
- font.weight.semibold: unknown
- font.weight.bold: 700

Line heights:
- lineHeight.body: var(--wp--custom--typography--line-height--normal)
- lineHeight.heading: var(--wp--custom--typography--line-height--tiny)

Text styles (portable):
- textStyle.body:
  - fontFamily: font.family.sans
  - fontSize: font.size.2
  - lineHeight: lineHeight.body
- textStyle.h1:
  - fontFamily: font.family.sans
  - fontSize: font.size.4
  - fontWeight: font.weight.bold
  - lineHeight: lineHeight.heading

### 2.3 Spacing
Scale:
- space.1: 1.5rem
- space.2: 2rem
- space.3: clamp(2.25rem, 4vw, 2.75rem)
- space.4: clamp(2.75rem, 6vw, 3.25rem)
- space.5: clamp(3.25rem, 8vw, 6.25rem)
- space.6: clamp(4rem, 10vw, 8rem)
- space.7: unknown

Guidelines:
- Use smaller steps (1–3) inside components
- Use larger steps (5–7) between sections

### 2.4 Radius, Shadow, Border
Radius:
- radius.sm: 0
- radius.md: unknown
- radius.lg: unknown

Shadow:
- shadow.1: unknown
- shadow.2: unknown

Border:
- border.default: 1px 0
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
- paddingX: {space.2}
- paddingY: {space.1}
- radius: {radius.sm}
- focusRing: 2px {color.focusRing}
Secondary:
- background: transparent
- border: 1px {color.border}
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
- paddingX: {space.2}
- radius: {radius.sm}
- border: 1px {color.border}
- text: {color.text}
- placeholder: {color.muted}
Focus:
- ring: 2px {color.focusRing}

### 3.3 Card
Variants: default, elevated (if present)
Default:
- background: {color.surface}
- border: 1px {color.border}
- radius: {radius.md}
- padding: {space.4}
Elevated:
- shadow: {shadow.2}

---

## 4. Layout & Patterns
Max content width: 650px
Grid: unknown
Section spacing: space.6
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
- Missing token: color.surface, color.muted, color.primaryHover, color.border, color.focusRing, font.family.mono, font.size.5, font.size.6, font.weight.medium, font.weight.semibold, radius.md, radius.lg, shadow.1, shadow.2, border.focus, bp.sm, bp.md, bp.lg, bp.xl, space.7, grid, navigation pattern
- Improvement: Add semantic surface and muted color tokens for better accessibility and component clarity. Consider defining breakpoints and larger spacing steps for responsive layouts.

---

## 7. WordPress Mapping (optional)
Theme: twentytwentytwo
- .wp-block-button__link => Button/primary
- .wp-block-navigation a => NavLink
- Block styles:
  - unknown