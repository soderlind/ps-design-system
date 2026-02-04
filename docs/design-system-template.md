# Design System: {{theme.name}}
DesignSystemVersion: 1.0
GeneratedAt: {{meta.generatedAt}}
Source: WordPress theme analysis ({{meta.mode}})
ConfidenceSummary:
- Tokens: {{confidence.tokens}}   # high/medium/low
- Components: {{confidence.components}}
- Layout: {{confidence.layout}}

---

## 0. Guardrails (for AI consumers)
- Do not invent token values. If something is missing, write `unknown` and add it to **Recommendations**.
- Prefer semantic token usage (e.g., `color.text`) over raw scale tokens unless specified.
- Maintain accessibility rules (focus visible, contrast targets).

---

## 1. Brand & Voice
Personality: {{brand.personality | unknown}}
Tone:
- {{brand.tone.1}}
- {{brand.tone.2}}
Content/UX principles:
- {{brand.principle.1}}
- {{brand.principle.2}}

---

## 2. Design Tokens (canonical)

### 2.1 Color
Base scale (optional):
- color.gray.50: {{... | optional}}
- color.gray.100: {{... | optional}}
Semantic roles:
- color.background: {{tokens.color.background}}
- color.surface: {{tokens.color.surface}}
- color.text: {{tokens.color.text}}
- color.muted: {{tokens.color.muted}}
- color.primary: {{tokens.color.primary}}
- color.primaryHover: {{tokens.color.primaryHover | unknown}}
- color.secondary: {{tokens.color.secondary | unknown}}
- color.border: {{tokens.color.border}}
- color.focusRing: {{tokens.color.focusRing}}

Rules:
- Default background uses `color.background`
- Cards/panels use `color.surface`
- Body text uses `color.text`, secondary text uses `color.muted`

### 2.2 Typography
Font families:
- font.family.sans: {{tokens.typography.fontFamily.sans}}
- font.family.serif: {{tokens.typography.fontFamily.serif | optional}}
- font.family.mono: {{tokens.typography.fontFamily.mono | optional}}

Type scale:
- font.size.1: {{tokens.typography.fontSize.1}}
- font.size.2: {{tokens.typography.fontSize.2}}
- font.size.3: {{tokens.typography.fontSize.3}}
- font.size.4: {{tokens.typography.fontSize.4}}
- font.size.5: {{tokens.typography.fontSize.5}}
- font.size.6: {{tokens.typography.fontSize.6}}

Weights:
- font.weight.regular: {{tokens.typography.fontWeight.regular}}
- font.weight.medium: {{tokens.typography.fontWeight.medium | optional}}
- font.weight.semibold: {{tokens.typography.fontWeight.semibold}}
- font.weight.bold: {{tokens.typography.fontWeight.bold | optional}}

Line heights:
- lineHeight.body: {{tokens.typography.lineHeight.body}}
- lineHeight.heading: {{tokens.typography.lineHeight.heading}}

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
(Repeat for h2–h6, small, caption as needed.)

### 2.3 Spacing
Scale:
- space.1: {{tokens.space.1}}
- space.2: {{tokens.space.2}}
- space.3: {{tokens.space.3}}
- space.4: {{tokens.space.4}}
- space.5: {{tokens.space.5}}
- space.6: {{tokens.space.6}}
- space.7: {{tokens.space.7}}

Guidelines:
- Use smaller steps (1–3) inside components
- Use larger steps (5–7) between sections

### 2.4 Radius, Shadow, Border
Radius:
- radius.sm: {{tokens.radius.sm}}
- radius.md: {{tokens.radius.md}}
- radius.lg: {{tokens.radius.lg | optional}}

Shadow:
- shadow.1: {{tokens.shadow.1 | optional}}
- shadow.2: {{tokens.shadow.2 | optional}}

Border:
- border.default: {{tokens.border.default}}
- border.focus: {{tokens.border.focus | optional}}

### 2.5 Breakpoints
- bp.sm: {{tokens.breakpoint.sm}}
- bp.md: {{tokens.breakpoint.md}}
- bp.lg: {{tokens.breakpoint.lg}}
- bp.xl: {{tokens.breakpoint.xl | optional}}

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
- height: {{components.input.height | 44px}}
- paddingX: {space.4}
- radius: {radius.sm}
- border: 1px {color.border}
- text: {color.text}
- placeholder: {color.muted}
Focus:
- ring: 2px {color.focusRing}

(Repeat for Select, Textarea, Checkbox, etc. only if present in extraction.)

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
Max content width: {{layout.maxWidth | unknown}}
Grid: {{layout.grid | unknown}}
Section spacing: {{layout.sectionSpacing | e.g. space.7}}
Navigation pattern: {{layout.navPattern | unknown}}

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
- Missing token: {{recommendations.1}}
- Improvement: {{recommendations.2}}

---

## 7. WordPress Mapping (optional)
Theme: {{theme.stylesheet}}
- .wp-block-button__link => Button/primary
- .wp-block-navigation a => NavLink
- Block styles:
  - {{wpMapping.blockStyles | optional}}