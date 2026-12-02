# TranslatePress Translation Workflow

Use this workflow when a user asks to translate pages, posts or products on a site that uses TranslatePress with AI Translation For TranslatePress (Pro). The goal is a page that reads fully in the target language, not a save that returned success.

## How TranslatePress differs

- TranslatePress does not create a copy of each post per language. All languages share one post, and TranslatePress translates the page **string by string** as it is rendered.
- A page's strings come in two types: `regular` (the page content, plus SEO title and meta description when SEO translation is on) and `gettext` (text printed by the theme and plugins, such as buttons and footer text).
- A string's translation is shared: the same text on another page uses the same translation.
- Languages are added and removed in TranslatePress itself (its own `translatepress/*` tools, when available). These tools do not change languages.

## Core rules

1. Translate only what the user asked for. Do not translate other pages without permission.
2. Start with `get-site-info`. If `requirements.ready` is false, tell the user `requirements.message` and stop. If `requirements.can_save` is false, you can read but not save.
3. Use language codes exactly as listed in `translatepress.target_languages` (for example `fr_FR`, `de_DE_formal`).
4. Keep HTML tags and attributes, placeholders (`%s`, `%1$s`, `{name}`, `[shortcode]`), URLs, e-mail addresses and brand names unchanged. Translate only the human-readable text.
5. A successful call is not completion. Read every result, and verify with `get-translation-status`.
6. Never call `clear-translations` unless the user explicitly asked to remove or redo a translation, and confirm the page and language first.

## Steps

1. `get-site-info`: read the languages, the AI providers that have a key, and whether slug translation is on.
2. `list-posts`: find the ID of each requested page. Filter with `post_type` and `search`.
3. For each page and target language, choose one of the two ways below.

### A. You translate (default)

1. `get-page-strings` with `post_id` and `target_language`. It returns the pending strings; page through with `offset` and `limit` while `has_more` is true.
2. Translate each `original`. Keep its markup.
3. `save-translations` with up to 100 items, each `{ "id", "type", "translated" }` copied from the strings you received. Add `slugs` with a translation for each entry in `pending_slugs` when slug translation is on: lowercase words joined by hyphens, for example `{ "original": "about-us", "translated": "a-propos" }`.
4. Read `saved`, `not_found` and `rejected`. Retry rejected items with a fixed translation; for `not_found` call `get-page-strings` again, because the page changed.

### B. The add-on translates

Use `auto-translate-page` when the user wants the add-on's configured AI (OpenAI, Google Gemini or Anthropic) to translate, or when the page is very large. It uses the site owner's API key and credits.

1. Call it with `post_id` and `target_language`. Repeat while `remaining` is above 0.
2. If `rate_limited` is true or `errors` is not empty, stop and tell the user.
3. For pending URL slugs, call `auto-translate-slugs` with the same post and language to use the configured AI, or translate them yourself through `save-translations`. Read `slugs.rejected`, `errors`, `rate_limited` and `pending_slugs`. Repeat only while work remains and there are no errors or rate limits.

## Settings and provider checks

- Read `get-translation-settings` before changing configuration. Use `update-translation-settings` for provider switches, models, custom prompt and request limits. It accepts only named settings and never exposes or changes API keys. `google` means Google Gemini; Chrome and Edge providers need a browser.
- `test-provider` translates a short sample using the saved model and prompt without saving to the site. It spends AI credits and is throttled; do not test repeatedly after a rate limit.
- `configure-auto-translation` controls future frontend page visits, not the current translation job. It requires an enabled provider with a key, an AutoTP license, and TranslatePress core machine translation turned off.
- `get-translation-usage` reports the automatic frontend translation counter, which resets at midnight UTC. It does not include bulk/MCP translation or provider billing.
- `configure-language-detection` controls browser/IP detection for visitors. Change it only when requested.
- Use `get-seo-settings` and `update-seo-settings` for SEO and slug switches. Changes take full effect on the next request. Existing translations are kept.
- Inspect `updated`, `failed_options` and the effective `settings` after every settings write. Omitted settings are preserved.

## Verify and report

1. Call `get-translation-status` with the post IDs and languages you worked on.
2. The job is complete only when it returns `complete: true`. Otherwise go back to step 3 for the items with pending strings, or report them.
3. Give the user each page's `review_url` and mention that a page cache may show old text until it is purged.
