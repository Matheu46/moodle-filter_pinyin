# Moodle plugin: filter_pinyin

## v1.0.0 (2026-12-25)

Initial public release for the Moodle Plugins Directory.

### Features
- **Automatic Offline HSK Dictionary**: Bundled dictionary with 18,091 Simplified and Traditional Chinese entries (HSK 1–7+), forward maximum-matching segmentation, and Moodle MUC application caching (`db/caches.php`).
- **HSK Level Filtering**: Annotate all dictionary words (`all`), restrict to higher levels (`hsk2` through `hsk7`), or disable automatic lookup (`off`).
- **Inline Markup**: Explicit `{hanzi|pinyin}` syntax supporting both tone-marked (`{你好|nǐ hǎo}`) and numbered Pinyin (`{你好|ni3 hao3}`, `{中国|zhong1guo2}`, `{绿|lv4}`, `{女|nu:3}`, `{吗|ma5}`) with standard vowel priority rules.
- **Custom Word Lists with Cascading Inheritance**: Supports `|` and `=` entry formats with longest-match sorting and full cascading inheritance (`Inline markup` → `Activity` → `Course` → `Category` → `Site` → `HSK Dictionary`) cached at request level.
- **Tone Coloring & Accessibility**: Distinct CSS tone colors (tones 1–4 and neutral) for both characters and Pinyin, Pinyin only, or disabled; light and dark mode palettes (`prefers-color-scheme: dark` and `[data-bs-theme="dark"]`), keyboard focus indicators, and `prefers-reduced-motion` support.
- **Display Modes**: Always visible (`always`), reveal on hover/focus/tap (`hover`), and first occurrence only (`first`).
- **Reader Toggle Bar**: Optional floating toolbar (`filter_pinyin/toggle` AMD module) to toggle Pinyin and tone colors using browser `localStorage`, with configurable positioning (`bottom-left` default, `bottom-right`, `bottom-center`, `top-left`, `top-right`) cascading by context.

### Security, Privacy & Quality
- HTML-safe text-node processing protecting attributes and nested `<script>`, `<style>`, `<code>`, `<pre>`, `<textarea>`, and existing `<ruby>` blocks with exact closing tag backreferences.
- Privacy API `null_provider` implementation (no personal data stored on the server).
- Third-party attribution (`thirdpartylibs.xml`), Composer packaging (`composer.json`), GPL v3 license, and GitHub Actions CI covering Moodle 4.5 and `main` on PostgreSQL and MariaDB.
