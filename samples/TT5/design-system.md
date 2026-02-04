# Design System: Twenty Twenty-Five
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
- Neutral
Content/UX principles:
- Accessibility-first
- Consistent visual rhythm

---

## 2. Design Tokens (canonical)

### 2.1 Color
Base scale (optional):
- color.gray.50: unknown
- color.gray.100: unknown
Semantic roles:
- color.background: #FFFFFF
- color.surface: unknown
- color.text: #111111
- color.muted: unknown
- color.primary: #FFEE58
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
- font.family.sans: Manrope, sans-serif
- font.family.serif: unknown
- font.family.mono: "Fira Code", monospace

Type scale:
- font.size.1: 0.875rem
- font.size.2: 1rem
- font.size.3: 1.38rem
- font.size.4: 1.75rem
- font.size.5: 2.15rem
- font.size.6: unknown

Weights:
- font.weight.regular: 400
- font.weight.medium: 500
- font.weight.semibold: 600
- font.weight.bold: 700

Line heights:
- lineHeight.body: 1.4
- lineHeight.heading: 1.125

Text styles (portable):
- textStyle.body:
  - fontFamily: font.family.sans
  - fontSize: font.size.2
  - lineHeight: lineHeight.body
- textStyle.h1:
  - fontFamily: font.family.sans
  - fontSize: font.size.6
  - fontWeight: font.weight.semibold
  - lineHeight: lineHeight.heading
- textStyle.h2:
  - fontFamily: font.family.sans
  - fontSize: font.size.5
  - fontWeight: font.weight.semibold
  - lineHeight: lineHeight.heading
- textStyle.h3:
  - fontFamily: font.family.sans
  - fontSize: font.size.4
  - fontWeight: font.weight.semibold
  - lineHeight: lineHeight.heading

### 2.3 Spacing
Scale:
- space.1: 10px
- space.2: 20px
- space.3: 30px
- space.4: clamp(30px, 5vw, 50px)
- space.5: clamp(30px, 7vw, 70px)
- space.6: clamp(50px, 7vw, 90px)
- space.7: clamp(70px, 10vw, 140px)

Guidelines:
- Use smaller steps (1–3) inside components
- Use larger steps (5–7) between sections

### 2.4 Radius, Shadow, Border
Radius:
- radius.sm: 0px
- radius.md: 100px
- radius.lg: 4px

Shadow:
- shadow.1: var:preset|shadow|natural
- shadow.2: unknown

Border:
- border.default: 0 0 0 2px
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
- paddingX: {space.4}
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
- padding: {space.6}
Elevated:
- shadow: {shadow.2}

---

## 4. Layout & Patterns
Max content width: 645px
Grid: unknown
Section spacing: space.7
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
- Missing token: color.surface, color.muted, color.primaryHover, color.secondary, color.border, color.focusRing, shadow.2, border.focus, breakpoints, grid
- Improvement: Add semantic tokens for surface, muted, border, focusRing for better accessibility and theme completeness.

---

## 7. WordPress Mapping (optional)
Theme: twentytwentyfive
- .wp-block-button__link => Button/primary
- .wp-block-navigation a => NavLink
- Block styles:
  - unknown