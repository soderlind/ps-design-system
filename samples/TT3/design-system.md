# Design System: Twenty Twenty-Three
DesignSystemVersion: 1.0
GeneratedAt: 2026-02-04
Source: WordPress theme analysis (full-system)
ConfidenceSummary:
- Tokens: high
- Components: high
- Layout: high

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
- Minimalist
Content/UX principles:
- Accessibility first
- Responsive by default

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
- color.primary: #9DFF20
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
- font.family.sans: var(--wp--preset--font-family--system-font)
- font.family.serif: "Source Serif Pro", serif
- font.family.mono: 'IBM Plex Mono', monospace

Type scale:
- font.size.1: 1rem
- font.size.2: 1.125rem
- font.size.3: 1.75rem
- font.size.4: 2.25rem
- font.size.5: 10rem
- font.size.6: unknown

Weights:
- font.weight.regular: 400
- font.weight.medium: 500
- font.weight.semibold: 600
- font.weight.bold: 700

Line heights:
- lineHeight.body: 1.6
- lineHeight.heading: 1.2

Text styles (portable):
- textStyle.body:
  - fontFamily: font.family.sans
  - fontSize: font.size.2
  - lineHeight: lineHeight.body
- textStyle.h1:
  - fontFamily: font.family.sans
  - fontSize: font.size.5
  - fontWeight: font.weight.bold
  - lineHeight: lineHeight.heading
- textStyle.h2:
  - fontFamily: font.family.sans
  - fontSize: font.size.4
  - fontWeight: font.weight.semibold
  - lineHeight: lineHeight.heading
- textStyle.h3:
  - fontFamily: font.family.sans
  - fontSize: font.size.3
  - fontWeight: font.weight.semibold
  - lineHeight: lineHeight.heading

### 2.3 Spacing
Scale:
- space.1: clamp(1.5rem, 5vw, 2rem)
- space.2: clamp(1.8rem, 1.8rem + ((1vw - 0.48rem) * 2.885), 3rem)
- space.3: clamp(2.5rem, 8vw, 4.5rem)
- space.4: clamp(3.75rem, 10vw, 7rem)
- space.5: clamp(5rem, 5.25rem + ((1vw - 0.48rem) * 9.096), 8rem)
- space.6: clamp(7rem, 14vw, 11rem)
- space.7: unknown

Guidelines:
- Use smaller steps (1–3) inside components
- Use larger steps (5–7) between sections

### 2.4 Radius, Shadow, Border
Radius:
- radius.sm: 8px
- radius.md: 0
- radius.lg: 99999px

Shadow:
- shadow.1: unknown
- shadow.2: unknown

Border:
- border.default: 2px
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
- paddingX: {space.5}
- paddingY: {space.3}
- radius: {radius.sm}
- focusRing: unknown
Secondary:
- background: transparent
- border: unknown
- text: {color.text}
Ghost:
- background: transparent
- text: {color.primary}

Interaction:
- Only one primary button per view when possible
- Hover must increase contrast/affordance without layout shift

---

### 3.2 Input
Variants: default, error, success (if present)
Anatomy: field, label, helperText, icon?, errorText?
States: default, hover, focus, disabled, invalid

Default:
- height: 44px
- paddingX: {space.4}
- radius: {radius.sm}
- border: unknown
- text: {color.text}
- placeholder: unknown
Focus:
- ring: unknown

---

### 3.3 Card
Variants: default, elevated (if present)
Default:
- background: unknown
- border: unknown
- radius: {radius.md}
- padding: {space.6}
Elevated:
- shadow: unknown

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
- Missing token: color.surface, color.muted, color.primaryHover, color.secondary, color.border, color.focusRing, space.7, shadow.1, shadow.2, border.focus, bp.sm, bp.md, bp.lg, bp.xl, grid, navigation pattern, card background/border/shadow, input border/placeholder/focusRing
- Improvement: Add explicit muted text color, surface color, and focus ring color for accessibility and clarity.

---

## 7. WordPress Mapping (optional)
Theme: twentytwentythree
- .wp-block-button__link => Button/primary
- .wp-block-navigation a => NavLink
- Block styles:
  - unknown