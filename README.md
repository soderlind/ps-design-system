# PS Design System

> A PoC and still in early development — use at your own risk!

Extract design systems from WordPress themes using deterministic parsing and AI synthesis.

[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-blue.svg)](https://www.php.net/)
[![WordPress 6.8+](https://img.shields.io/badge/WordPress-6.8%2B-blue.svg)](https://wordpress.org/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPL%20v2%2B-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

## Description

PS Design System is a WordPress plugin that extracts design tokens and patterns from any WordPress theme, producing a structured design system document. It uses a two-step process:

1. **Deterministic Extraction** — Parses CSS files, `theme.json`, and template files to extract raw design tokens (colors, typography, spacing, etc.)
   
   Example: [samples/TT5/extraction.json](samples/TT5/extraction.json)

2. **AI Synthesis** — Uses LLM providers (OpenAI, Anthropic Claude, Azure OpenAI) to analyze, deduplicate, and synthesize tokens into a coherent design system
   
   Example: 
    - [samples/TT5/design-system.md](samples/TT5/design-system.md)
	- [samples/TT5/tokens.json](samples/TT5/tokens.json)
	- [samples/TT5/figma-tokens.json](samples/TT5/figma-tokens.json)
	- [samples/TT5/styleguide.html](https://htmlpreview.github.io/?https://github.com/soderlind/ps-design-system/blob/main/samples/TT5/styleguide.html)

## Features

- 🎨 **Design Token Extraction** — Colors, typography, spacing, shadows, borders, and more
- 📄 **theme.json Support** — Full support for WordPress block theme configuration
- 🤖 **Multi-Provider LLM** — Choose between OpenAI, Anthropic Claude, or Azure OpenAI
- 🔐 **Secure API Keys** — Sodium encryption for stored API credentials
- ⚡ **Background Processing** — Action Scheduler for chunked extraction of large themes
- 📊 **Progress Tracking** — Real-time job status updates in the admin UI
- 📥 **Multiple Outputs** — Export as JSON tokens, full design system, HTML styleguide, or Figma Tokens Studio file
- 🎯 **Figma Integration** — Import tokens directly into Figma via [Tokens Studio](https://tokens.studio/) plugin

## Requirements

- PHP 8.3 or higher
- WordPress 6.8 or higher
- Sodium PHP extension (included in PHP 7.2+)
- Composer (for development)

## Installation

### From Source

```bash
# Clone the repository
git clone https://github.com/soderlind/ps-design-system.git

# Install dependencies
cd ps-design-system
composer install --no-dev

# Copy to your WordPress plugins directory
cp -r ps-design-system /path/to/wp-content/plugins/
```

### Composer

```bash
composer require soderlind/ps-design-system
```

## Configuration

1. Navigate to **Design System → Settings**
2. Enter your API key for at least one provider:
   - **OpenAI** — Get your key at [platform.openai.com](https://platform.openai.com/)
   - **Anthropic** — Get your key at [console.anthropic.com](https://console.anthropic.com/)
   - **Azure OpenAI** — Configure endpoint, deployment, and API key
3. Save settings

## Usage

1. Go to **Design System → Generate**
2. Select the theme to analyze
3. Choose extraction scope:
   - **Tokens Only** — Just design tokens (fastest)
   - **Tokens + Components** — Tokens and UI component patterns
   - **Full System** — Complete design system with templates
4. Select your LLM provider
5. Click **Generate Design System**
6. Download the results when complete

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                      WordPress Admin                         │
├─────────────────────────────────────────────────────────────┤
│  Generate Page  │  History Page  │  Settings Page           │
├─────────────────────────────────────────────────────────────┤
│                      Job Manager                             │
│  (Action Scheduler for background processing)                │
├──────────────┬──────────────────┬───────────────────────────┤
│   Extractor  │    Normalizer    │      LLM Client           │
│  (CSS/JSON)  │  (Dedupe/Score)  │  (AI Synthesis)           │
├──────────────┴──────────────────┼───────────────────────────┤
│                                 │    Figma Generator        │
│                                 │  (Tokens Studio format)   │
├─────────────────────────────────┴───────────────────────────┤
│                      Providers                               │
│    OpenAI    │    Anthropic     │    Azure OpenAI           │
└─────────────────────────────────────────────────────────────┘
```

## Development

### Prerequisites

- PHP 8.3+
- Composer
- Node.js 20+
- npm

### Setup

```bash
# Install PHP dependencies
composer install

# Install JavaScript dependencies
npm install
```

### Testing

```bash
# Run PHP tests (Pest)
composer test

# Run JavaScript tests (Vitest)
npm test

# Run all tests
composer test && npm test
```

### Code Style

```bash
# Check PHP code style
composer phpcs

# Fix PHP code style
composer phpcbf

# Lint JavaScript
npm run lint
```

## Hooks

### Filters

```php
// Modify extracted tokens before normalization
add_filter( 'ps_ds_extracted_tokens', function( $tokens, $theme, $job_id ) {
    // Modify $tokens
    return $tokens;
}, 10, 3 );

// Modify the system prompt sent to LLM
add_filter( 'ps_ds_system_prompt', function( $prompt, $scope ) {
    return $prompt . "\n\nAdditional instructions...";
}, 10, 2 );

// Modify final design system output
add_filter( 'ps_ds_design_system', function( $design_system, $job_id ) {
    // Add custom properties
    return $design_system;
}, 10, 2 );
```

### Actions

```php
// Fired when extraction starts
add_action( 'ps_ds_extraction_started', function( $job_id, $theme ) {
    // Log or notify
}, 10, 2 );

// Fired when job completes
add_action( 'ps_ds_job_complete', function( $job_id, $outputs ) {
    // Post-processing
}, 10, 2 );

// Fired on job failure
add_action( 'ps_ds_job_failed', function( $job_id, $error ) {
    // Error handling
}, 10, 2 );
```

## Output Format

The generated design system follows a structured JSON schema:

```json
{
  "version": "1.0",
  "theme": "theme-name",
  "generated_at": "2026-02-04T12:00:00Z",
  "tokens": {
    "colors": {
      "primary": { "value": "#007bff", "usage": "primary-actions" },
      "secondary": { "value": "#6c757d", "usage": "secondary-elements" }
    },
    "typography": {
      "fontFamilies": [...],
      "fontSizes": [...],
      "lineHeights": [...]
    },
    "spacing": {
      "scale": [4, 8, 16, 24, 32, 48, 64],
      "unit": "px"
    }
  },
  "components": [...],
  "patterns": [...]
}
```

## Contributing

Contributions are welcome! Please read our [Contributing Guide](CONTRIBUTING.md) for details.

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## License

This project is licensed under the GPL v2 or later — see the [LICENSE](LICENSE) file for details.

## Credits

- [Per Soderlind](https://github.com/soderlind) — Author
- [PHP CSS Parser](https://github.com/sabberworm/PHP-CSS-Parser) — CSS parsing library
- [Action Scheduler](https://github.com/woocommerce/action-scheduler) — Background processing
- [Brain Monkey](https://github.com/Brain-WP/BrainMonkey) — WordPress mocking for tests

## Support

- 🐛 [Report a bug](https://github.com/soderlind/ps-design-system/issues/new?template=bug_report.md)
- 💡 [Request a feature](https://github.com/soderlind/ps-design-system/issues/new?template=feature_request.md)
- 📖 [Documentation](https://github.com/soderlind/ps-design-system/wiki)
- 🧾 [Changelog](CHANGELOG.md)
