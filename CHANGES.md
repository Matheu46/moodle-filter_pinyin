# Moodle plugin: filter_pinyin

## v0.2.0 (2026-12-25)

### Features
- Added bundled offline HSK dictionary (18,091 Simplified and Traditional entries, HSK 1–7+) with forward maximum-matching segmentation and MUC application caching (`db/caches.php`).
- Added HSK level filtering (`off`, `all`, `hsk2` through `hsk7`) configurable globally and locally per category, course, or activity.
- Added display modes: always visible (`always`), hover/focus/tap (`hover`), and first occurrence only (`first`).
- Added optional floating reader toggle bar (`filter_pinyin/toggle` AMD module) to show/hide Pinyin and tone colors with `localStorage` persistence.
- Added dark mode tone color palette (`prefers-color-scheme: dark` and `[data-bs-theme="dark"]`), keyboard focus indicators, and `prefers-reduced-motion` support.
- Added cascading local configuration inheritance (`site -> category -> course -> activity`) with request-level caching.

### Packaging & Documentation
- Added `README.md`, `CHANGES.md`, `LICENSE`, `composer.json`, `thirdpartylibs.xml`, and GitHub Actions Moodle Plugin CI workflow.

## v0.1.0 (2026-12-24)

### Initial Release
- Inline `{hanzi|pinyin}` markup parser with numbered-to-diacritic Pinyin conversion and standard vowel priority rules.
- Tone detection (1–4 and neutral) and per-character HTML5 `<ruby>` rendering with tone color classes.
- Custom word list support (`|` and `=` formats) with longest-match sorting.
- HTML-safe text-node processing protecting tags, attributes, `<code>`, `<pre>`, `<script>`, `<style>`, `<textarea>`, and existing `<ruby>` blocks.
- English (`en`) and Privacy API `null_provider`.
