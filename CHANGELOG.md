# Changelog

All notable changes to PS Design System will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Planned
- WP-CLI integration for command-line generation
- REST API endpoints for headless usage
- Figma export format
- CSS Custom Properties output
- Design token validation against W3C DTCG spec

## [0.1.1] - 2026-02-04

### Fixed
- Settings page "Cannot use object as array" error when rendering template
- JavaScript i18n strings not loading (`settingsSaved`, `configured`, etc.)

### Added
- Azure OpenAI API Version setting (configurable, defaults to `2024-10-21`)
- PHPStan static analysis at level 8 with WordPress stubs
- `get_all_settings()` method in Settings class for template usage

### Changed
- Settings page UI redesigned with provider selector at top
- Provider configuration fields now show/hide based on selected provider
- Cleaner section organization: AI Provider, Generation Defaults, Advanced
- Improved responsive styling for provider settings cards

## [0.1.0] - 2026-02-04

### Added
- Initial plugin release
- **Deterministic Extraction**
  - CSS file parsing with PHP CSS Parser
  - `theme.json` extraction for block themes
  - Support for colors, typography, spacing, shadows, and borders
  - Chunked processing for large themes (5 files per chunk)
- **AI Synthesis**
  - OpenAI GPT-4.1 integration
  - Anthropic Claude integration
  - Azure OpenAI integration
  - Configurable model selection per provider
  - Automatic retry with exponential backoff
- **Security**
  - Sodium encryption for API key storage
  - Nonce verification on all AJAX endpoints
  - Capability checks for admin operations
- **Background Processing**
  - Action Scheduler integration
  - Job queue with status tracking
  - Progress reporting via AJAX polling
- **Admin Interface**
  - Generate page with theme/scope/provider selection
  - Real-time progress bar during extraction
  - Job history with download/delete actions
  - Settings page for provider configuration
  - Password visibility toggle for API keys
- **Output Formats**
  - JSON design tokens
  - Full design system document
  - HTML styleguide (optional)
- **PHP 8.3+ Features**
  - Backed enums for JobStatus, Scope, and Provider
  - Typed class constants
  - Readonly classes for providers
  - `#[\Override]` attributes
  - `json_validate()` for response validation
- **Testing Infrastructure**
  - Pest PHP for unit testing
  - Brain Monkey for WordPress mocking
  - Vitest for JavaScript testing
  - 67 tests passing

### Technical Details
- Namespace: `Soderlind\DesignSystem`
- Minimum PHP: 8.3
- Minimum WordPress: 6.8
- Tested up to WordPress: 6.9

[Unreleased]: https://github.com/soderlind/ps-design-system/compare/v0.1.1...HEAD
[0.1.1]: https://github.com/soderlind/ps-design-system/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/soderlind/ps-design-system/releases/tag/v0.1.0
