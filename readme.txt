=== PS Design System ===
Contributors: PerS
Tags: design-system, design-tokens, theme, css, ai, extraction
Requires at least: 6.8
Tested up to: 6.9
Requires PHP: 8.3
Stable tag: 0.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Extract design systems from WordPress themes using deterministic parsing and AI synthesis.

== Description ==

PS Design System is a powerful tool that extracts design tokens and patterns from any WordPress theme, producing a structured design system document.

= Two-Step Process =

1. **Deterministic Extraction** — Parses CSS files, theme.json, and template files to extract raw design tokens
2. **AI Synthesis** — Uses LLM providers to analyze and synthesize tokens into a coherent design system

= Features =

* 🎨 **Design Token Extraction** — Colors, typography, spacing, shadows, borders, and more
* 📄 **theme.json Support** — Full support for WordPress block theme configuration
* 🤖 **Multi-Provider LLM** — Choose between OpenAI, Anthropic Claude, or Azure OpenAI
* 🔐 **Secure API Keys** — Sodium encryption for stored API credentials
* ⚡ **Background Processing** — Chunked extraction for large themes
* 📊 **Progress Tracking** — Real-time job status updates
* 📥 **Multiple Outputs** — Export as JSON tokens, full design system, HTML styleguide, or Figma Tokens Studio file
* 🎯 **Figma Integration** — Import tokens directly into Figma via Tokens Studio plugin

= Use Cases =

* Document existing theme design decisions
* Create design tokens for headless WordPress projects
* Audit theme consistency and patterns
* Generate styleguides for development teams
* Migrate design systems between projects

== Installation ==

1. Upload the `ps-design-system` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Design System → Settings
4. Enter your API key for at least one LLM provider
5. Start generating design systems!

= Requirements =

* PHP 8.3 or higher
* WordPress 6.8 or higher
* API key for OpenAI, Anthropic, or Azure OpenAI

== Frequently Asked Questions ==

= Which LLM provider should I use? =

All three providers work well. OpenAI GPT-4.1 and Anthropic Claude are recommended for best results. Azure OpenAI is ideal for enterprise environments with existing Azure infrastructure.

= How long does extraction take? =

It depends on theme size:
* Small themes (< 50 files): 1-2 minutes
* Medium themes (50-200 files): 2-5 minutes
* Large themes (200+ files): 5-15 minutes

= Are my API keys secure? =

Yes. API keys are encrypted using libsodium before storage. They are only decrypted when making API requests and are never exposed in the admin UI after saving.

= Can I extract from child themes? =

Yes. Select the child theme from the dropdown, and the plugin will extract tokens from both the child and parent theme, with child theme values taking precedence.

= What output formats are available? =

* **JSON Tokens** — Raw design tokens in JSON format
* **Design System** — Full structured design system document
* **HTML Styleguide** — Visual styleguide for documentation
* **Figma Tokens** — Tokens Studio compatible file for direct Figma import

= Does this work with classic themes? =

Yes. The plugin extracts tokens from CSS files regardless of theme type. Block themes with theme.json provide additional structured data.


== Changelog ==

= 0.4.0 =
* Added: Figma Tokens Studio export (figma-tokens.json) generated automatically with every job
* Added: Figma download button on History page and completion screen
* Added: `Figma_Generator` class converts flat tokens into W3C DTCG / Tokens Studio format
* Added: Sample figma-tokens.json files for TT2, TT3, TT4, and TT5 themes

= 0.3.0 =
* Added: Extraction download button on History page when outputs are available
* Added: Job status now returns job_id for reliable downloads
* Fixed: AJAX Scope enum autoload error (missing import)
* Fixed: "Missing parameters" when downloading extraction output
* Fixed: Line-height normalization now reliably sets body/heading values
* Changed: Primary color prefers palette-derived values when text/background overlap
* Changed: Font scale dedupe tightened for theme.json sizes
* Changed: Font family resolution prefers literal values over unresolved presets
* Changed: AI synthesis prompt avoids missing font sizes and maps mono fonts

= 0.2.0 =
* Added: Block theme support with theme.json layout tokens
* Added: Preset reference resolution (var:preset|color|base)
* Added: Semantic color mapping from theme.json styles
* Added: Improved font detection (mono, serif, sans families)
* Added: clamp() CSS function parsing for fluid values
* Fixed: "Cannot access offset" errors in Normalizer
* Fixed: Download button labels showing "undefined"
* Fixed: History page HTML button visibility
* Fixed: Spacing/font size mixing CSS and theme.json sources
* Changed: Primary color detection uses saturation scoring
* Changed: Token normalization prioritizes theme.json values

= 0.1.1 =
* Fixed: Settings page "Cannot use object as array" error
* Fixed: JavaScript i18n strings not loading (settingsSaved, etc.)
* Added: Azure OpenAI API Version setting
* Added: PHPStan static analysis at level 8
* Improved: Settings page UI with provider selector and conditional fields
* Improved: Provider settings now show/hide based on selected provider

= 0.1.0 =
* Initial release
* Deterministic extraction from CSS and theme.json
* AI synthesis with OpenAI, Anthropic, and Azure OpenAI
* Background processing with Action Scheduler
* Secure API key storage with Sodium encryption
* Admin UI for generation, history, and settings
* JSON and HTML styleguide output formats

== Upgrade Notice ==

= 0.4.0 =
Adds Figma Tokens Studio export for direct import into Figma via Tokens Studio plugin.

= 0.3.0 =
Improves extraction download reliability, typography normalization, and synthesis output safety.

= 0.2.0 =
Major improvements to block theme extraction and design token accuracy.

= 0.1.1 =
Fixes settings page errors and adds Azure OpenAI API version support.

= 0.1.0 =
Initial release. Configure your LLM provider API key to get started.

== Developer Documentation ==

= Hooks =

**Filters:**

* `ps_ds_extracted_tokens` — Modify tokens before normalization
* `ps_ds_system_prompt` — Customize the LLM system prompt
* `ps_ds_design_system` — Modify final design system output

**Actions:**

* `ps_ds_extraction_started` — Fired when extraction begins
* `ps_ds_job_complete` — Fired when job finishes successfully
* `ps_ds_job_failed` — Fired on job failure

= CLI Commands =

The plugin integrates with WP-CLI:

`wp ps-ds generate twentytwentyfive --scope=tokens-only --provider=openai`

See `wp help ps-ds` for all available commands.

== Privacy Policy ==

This plugin sends theme data to third-party LLM providers (OpenAI, Anthropic, or Azure) for AI synthesis. No personal data is transmitted. Review each provider's privacy policy:

* OpenAI: https://openai.com/privacy
* Anthropic: https://www.anthropic.com/privacy
* Azure: https://privacy.microsoft.com/
