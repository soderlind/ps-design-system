# Plan: WordPress Design System Extraction Plugin (PHP-only)

Build a two-step WordPress plugin extracting design tokens from themes via PHP-based parsing, synthesizing a portable design system using user-selected LLM. Uses bundled Action Scheduler for chunked background jobs with sodium-encrypted API key storage.

## Steps

1. **Create plugin bootstrap with bundled Action Scheduler** — Main plugin file requiring `vendor/autoload.php`, bundle `woocommerce/action-scheduler` via Composer, register activation hook to create custom tables (`wp_ps_ds_jobs`, `wp_ps_ds_outputs`), add admin menu under Appearance, implement `manage_options` capability checks.

2. **Implement sodium-encrypted settings storage** — Create `Settings` class using `sodium_crypto_secretbox()` with key derived from `AUTH_KEY` + plugin-specific salt, store encrypted API keys in `wp_options` (openai_key, azure_openai_key + endpoint + deployment, anthropic_key), add settings page with provider selector and key input fields that never expose decrypted values in HTML.

3. **Build chunked PHP extraction with Action Scheduler** — Implement `Extractor` class that: (a) discovers theme files and creates manifest, (b) schedules `ps_ds_extract_chunk` actions for each CSS file batch (5–10 files per chunk), (c) uses `sabberworm/php-css-parser` for AST parsing per chunk, (d) stores intermediate results in job meta, (e) schedules `ps_ds_normalize` action when all chunks complete.

4. **Implement PHP token normalizer** — Create `Normalizer` class merging chunk results, applying deterministic heuristics: color role detection from selector patterns, typography clustering for font-size scale, spacing scale derivation, confidence scoring per `docs/wp-theme-extraction.v1.schema.json`, validate output against schema, store `extraction.json` in job output directory.

5. **Build multi-provider LLM client** — Create `LLM_Client` with provider classes: `OpenAI_Provider` (gpt-4.1+), `Azure_OpenAI_Provider` (user endpoint/deployment), `Anthropic_Provider` (claude-4+); implement `wp_remote_post` with 120s timeout, retry with exponential backoff (3 attempts), parse `#### FILE:` response sections, schedule as `ps_ds_synthesize` action.

6. **Create admin UI with job tracking** — Build generation page (theme selector, scope dropdown, provider override, styleguide toggle), progress display via AJAX polling (`wp_ps_ds_job_status`), history page listing jobs with status/download links, store outputs in `wp-content/uploads/ps-design-system/{job_id}/` with `design-system.md`, `tokens.json`, `extraction.json`, optional `styleguide.html`.

## File Structure

```
ps-design-system/
├── ps-design-system.php
├── composer.json                 # action-scheduler, sabberworm/php-css-parser
├── includes/
│   ├── class-settings.php        # Sodium-encrypted key storage
│   ├── class-extractor.php       # Chunked theme file extraction
│   ├── class-normalizer.php      # Token normalization + confidence
│   ├── class-llm-client.php      # Provider abstraction
│   ├── providers/
│   │   ├── class-openai.php
│   │   ├── class-azure-openai.php
│   │   └── class-anthropic.php
│   ├── class-job-manager.php     # Action Scheduler integration
│   └── class-admin.php           # UI + AJAX handlers
├── assets/
├── templates/
├── docs/                         # (existing)
└── prompt/                       # (existing)
```

## Job Flow (Action Scheduler)

| Action | Trigger | Description |
|--------|---------|-------------|
| `ps_ds_start_extraction` | User clicks "Generate" | Creates job record, schedules first chunk |
| `ps_ds_extract_chunk` | Recurring per chunk | Parses CSS batch, stores raw tokens, schedules next or normalize |
| `ps_ds_normalize` | All chunks done | Merges results, applies heuristics, saves extraction.json |
| `ps_ds_synthesize` | Normalize complete | Sends to LLM, parses response, saves final outputs |

## Database Schema

**`wp_ps_ds_jobs`**: `id`, `theme_slug`, `scope`, `provider`, `status` (pending/extracting/normalizing/synthesizing/complete/failed), `total_chunks`, `completed_chunks`, `error_message`, `created_at`, `completed_at`

**`wp_ps_ds_outputs`**: `id`, `job_id`, `file_type` (extraction/design-system/tokens/styleguide), `file_path`, `created_at`

## Reference Documents

- `docs/wp-theme-extraction.v1.schema.json` — JSON Schema for extraction.json validation
- `docs/design-system-template.md` — Output template for design-system.md
- `docs/styleguide-skeleton.html` — Token-driven HTML styleguide renderer
- `docs/extraction-example.json` — Example extraction bundle
- `docs/dataflow.txt` — Product context and admin UI requirements
- `prompt/prompt-deterministic-extraction.md` — Step 1 prompt (extraction rules)
- `prompt/prompt-ai-synthesis.md` — Step 2 prompt (AI synthesis rules)
