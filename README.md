# Chinese Pinyin Filter (`filter_pinyin`)

A Moodle text filter plugin that automatically adds semantic HTML5 `<ruby>` Pinyin annotations with tone coloring above Simplified and Traditional Chinese characters.

## Features

- **Automatic Offline HSK Dictionary**: Includes 18,155 Simplified and Traditional entries (HSK 1–7+) with fast longest-match segmentation and Moodle MUC application caching — no external API required.
- **HSK Level Filtering**: Annotate all dictionary words (HSK 1+) or progressively hide Pinyin for lower HSK levels (e.g., annotate HSK 3+ or HSK 4+ only) as learners advance.
- **Inline Markup**: Explicit `{汉字|pinyin}` syntax supporting both tone-marked (`{你好|nǐ hǎo}`) and numbered Pinyin (`{你好|ni3 hao3}`, `{中国|zhong1guo2}`, `{绿|lv4}`, `{女|nu:3}`, `{吗|ma5}`).
- **Custom Word Lists with Cascading Inheritance**: Define custom `汉字|pinyin` or `汉字=pinyin` lists at site, category, course, or activity level. Deeper contexts automatically inherit and override parent contexts:
  `Inline markup` → `Activity` → `Course` → `Category` → `Site` → `HSK Dictionary`.
- **Tone Coloring (Light & Dark Mode)**: Distinct WCAG-conscious CSS colors for tones 1–4 and neutral tone (apply to both characters and Pinyin, Pinyin only, or none), customizable via CSS custom properties (`--filter-pinyin-tone-1` through `--filter-pinyin-tone-5`).
- **Display Modes**:
  - **Always show Pinyin**
  - **Show on hover, keyboard focus, or tap**
  - **Show on first occurrence only** per text block
- **Reader Toggle Bar**: Optional compact floating toolbar (only rendered on pages containing annotated Chinese text) allowing learners to toggle Pinyin and tone colors on/off, stored in browser `localStorage`. Supports configurable positioning (`bottom-left` by default, `bottom-right`, `bottom-center`, `top-left`, or `top-right`) at site, category, course, or activity level to avoid overlapping theme widgets or floating buttons.
- **HTML-Safe Processing**: Preserves HTML tags, attributes, `<script>`, `<style>`, `<code>`, `<pre>`, `<textarea>`, and existing `<ruby>` blocks without double annotation.
- **Privacy-Friendly**: Implements Moodle's `null_provider` — stores no personal data on the server.

## Companion Plugin

For easier authoring in Moodle's TinyMCE editor (visual modal, live tone-colored preview, reverse Pinyin → Hanzi lookup, and word list extraction), install the companion plugin [tiny_pinyin](https://github.com/Matheu46/moodle-tiny_pinyin).

## Requirements

- Moodle 4.5 or later (tested on Moodle 5.x)
- PHP 8.1 or later

## Installation

### Via ZIP / Moodle Admin
1. Download the plugin archive and extract it to `filter/pinyin` (or `public/filter/pinyin` in Moodle 5.1+).
2. Visit **Site administration → Notifications** to complete installation.
3. Enable **Chinese Pinyin** in **Site administration → Plugins → Filters → Manage filters**.

### Via Composer
```bash
composer require matheu46/moodle-filter_pinyin
```

## Usage

### Inline Markup
Write `{hanzi|pinyin}` anywhere Moodle filters text (Pages, Forums, Assignments, Quizzes, Labels):

```text
{你好|ni3 hao3}！{谢谢|xie4 xie5}，欢迎学习{中文|zhōng wén}。
```

### Custom Word Lists
Configure site-wide entries in **Site administration → Plugins → Filters → Chinese Pinyin**, or add context-specific overrides under **Course/Activity → Filters → Settings**:

```text
# One entry per line (supports | or =)
你好|ni3 hao3
中国=zhong1 guo2
中国人|zhong1 guo2 ren2
行|xing2
```

### Customizing Tone Colors
Override the CSS variables in your Moodle theme's custom SCSS/CSS:

```css
:root {
    --filter-pinyin-tone-1: #c62828;
    --filter-pinyin-tone-2: #b45309;
    --filter-pinyin-tone-3: #15803d;
    --filter-pinyin-tone-4: #1d4ed8;
    --filter-pinyin-tone-5: #52525b;
}
```

## Privacy

This plugin does not store any personal data in Moodle. Learner display preferences set via the optional reader toggle bar are stored locally in the user's browser (`localStorage`).

## Acknowledgements & Inspiration

The design of this plugin — including inline `{base|reading}` markup, context-specific custom word lists, and learner-focused reading controls — was inspired by [moodle-filter_ruby](https://github.com/adamjenkins/moodle-filter_ruby) by Adam Jenkins (for Japanese furigana).

The bundled offline dictionary (`data/dictionary.json`) is compiled from [complete-hsk-vocabulary](https://github.com/drkameleon/complete-hsk-vocabulary) (MIT License) with primary single-character readings resolved via [pinyin-data](https://github.com/mozillazg/pinyin-data) (`kMandarin`, MIT License / Unicode Unihan), both declared in `thirdpartylibs.xml`.

## License

Copyright © 2026 Matheus Mathias

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version. See [LICENSE](LICENSE) for details.
