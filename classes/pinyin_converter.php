<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Pinyin conversion, tone detection, and HTML ruby rendering utilities.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_pinyin;

/**
 * Converts numbered Pinyin to tone marks, detects tones, and renders HTML ruby.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pinyin_converter {
    /** @var string Tone coloring mode: color both Hanzi and Pinyin. */
    public const COLOR_BOTH = 'both';

    /** @var string Tone coloring mode: color Pinyin only. */
    public const COLOR_PINYIN = 'pinyin';

    /** @var string Tone coloring mode: no tone colors. */
    public const COLOR_NONE = 'none';

    /** @var string Display mode: always show Pinyin above characters. */
    public const DISPLAY_ALWAYS = 'always';

    /** @var string Display mode: show Pinyin only on hover/focus/tap. */
    public const DISPLAY_HOVER = 'hover';

    /** @var string Display mode: show Pinyin only on the first occurrence per text block. */
    public const DISPLAY_FIRST = 'first';

    /** @var array<string, array<int, string>> Mapping of plain vowels to tone-marked vowels (tones 1-4). */
    private const VOWEL_TONES = [
        'a' => [1 => 'ā', 2 => 'á', 3 => 'ǎ', 4 => 'à'],
        'e' => [1 => 'ē', 2 => 'é', 3 => 'ě', 4 => 'è'],
        'i' => [1 => 'ī', 2 => 'í', 3 => 'ǐ', 4 => 'ì'],
        'o' => [1 => 'ō', 2 => 'ó', 3 => 'ǒ', 4 => 'ò'],
        'u' => [1 => 'ū', 2 => 'ú', 3 => 'ǔ', 4 => 'ù'],
        'ü' => [1 => 'ǖ', 2 => 'ǘ', 3 => 'ǚ', 4 => 'ǜ'],
        'A' => [1 => 'Ā', 2 => 'Á', 3 => 'Ǎ', 4 => 'À'],
        'E' => [1 => 'Ē', 2 => 'É', 3 => 'Ě', 4 => 'È'],
        'I' => [1 => 'Ī', 2 => 'Í', 3 => 'Ǐ', 4 => 'Ì'],
        'O' => [1 => 'Ō', 2 => 'Ó', 3 => 'Ǒ', 4 => 'Ò'],
        'U' => [1 => 'Ū', 2 => 'Ú', 3 => 'Ǔ', 4 => 'Ù'],
        'Ü' => [1 => 'Ǖ', 2 => 'Ǘ', 3 => 'Ǚ', 4 => 'Ǜ'],
    ];

    /** @var array<int, string> Tone diacritic character sets for tone detection. */
    private const TONE_CHARS = [
        1 => 'āēīōūǖĀĒĪŌŪǕ',
        2 => 'áéíóúǘÁÉÍÓÚǗ',
        3 => 'ǎěǐǒǔǚǍĚǏǑǓǙ',
        4 => 'àèìòùǜÀÈÌÒÙǛ',
    ];

    /**
     * Convert a single Pinyin syllable (numbered or diacritic) to tone-marked form and detect its tone.
     *
     * @param string $syllable Raw syllable (e.g. "ni3", "lv4", "hǎo", "ma5", "de").
     * @return array{text: string, tone: int} Converted syllable text and tone number (1-5).
     */
    public static function convert_syllable(string $syllable): array {
        $normalized = str_replace(['u:', 'U:', 'v', 'V'], ['ü', 'Ü', 'ü', 'Ü'], trim($syllable));

        if ($normalized === '') {
            return ['text' => '', 'tone' => 5];
        }

        if (preg_match('/^(.+?)([0-5])$/u', $normalized, $matches)) {
            $base = $matches[1];
            $tone = (int) $matches[2];
            if ($tone === 0 || $tone === 5) {
                return ['text' => $base, 'tone' => 5];
            }
            return [
                'text' => self::apply_tone_mark($base, $tone),
                'tone' => $tone,
            ];
        }

        return [
            'text' => $normalized,
            'tone' => self::detect_tone($normalized),
        ];
    }

    /**
     * Parse a Pinyin reading string into individual converted syllables with detected tones.
     *
     * Supports space-separated syllables ("ni3 hao3", "nǐ hǎo"), concatenated numbered
     * syllables ("zhong1guo2"), and apostrophe-separated syllables ("xi1'an1", "Xī'ān").
     *
     * @param string $reading Raw Pinyin reading string.
     * @return array<int, array{text: string, tone: int}> List of syllables with tone metadata.
     */
    public static function parse_reading(string $reading): array {
        $reading = trim($reading);
        if ($reading === '') {
            return [];
        }

        $tokens = preg_split('/\s+/u', $reading, -1, PREG_SPLIT_NO_EMPTY);
        if ($tokens === false) {
            return [];
        }

        $syllables = [];
        foreach ($tokens as $token) {
            // Split concatenated numbered syllables (e.g. "zhong1guo2" -> "zhong1", "guo2")
            // and apostrophe-separated syllables (e.g. "xi1'an1" -> "xi1", "an1").
            $parts = preg_split("/(?<=[0-5])(?=[A-Za-züÜ])|'/u", $token, -1, PREG_SPLIT_NO_EMPTY);
            if ($parts === false) {
                continue;
            }
            foreach ($parts as $part) {
                $converted = self::convert_syllable($part);
                if ($converted['text'] !== '') {
                    $syllables[] = $converted;
                }
            }
        }

        return $syllables;
    }

    /**
     * Detect the tone number (1-5) of a diacritic Pinyin syllable.
     *
     * @param string $syllable Pinyin syllable with or without tone marks.
     * @return int Tone number (1-4 for marked tones, 5 for neutral tone).
     */
    public static function detect_tone(string $syllable): int {
        foreach (self::TONE_CHARS as $tone => $chars) {
            if (preg_match('/[' . $chars . ']/u', $syllable) === 1) {
                return $tone;
            }
        }
        return 5;
    }

    /**
     * Render semantic HTML5 ruby markup for Chinese characters and their Pinyin reading.
     *
     * @param string $hanzi Chinese characters (base text).
     * @param string $reading Pinyin reading (numbered or tone-marked).
     * @param string $tonecoloring One of COLOR_BOTH, COLOR_PINYIN, or COLOR_NONE.
     * @param string $displaymode One of DISPLAY_ALWAYS, DISPLAY_HOVER, or DISPLAY_FIRST.
     * @return string Safe HTML5 ruby string.
     */
    public static function render_ruby(
        string $hanzi,
        string $reading,
        string $tonecoloring = self::COLOR_BOTH,
        string $displaymode = self::DISPLAY_ALWAYS
    ): string {
        $syllables = self::parse_reading($reading);
        if (empty($syllables)) {
            return s($hanzi);
        }

        $chars = preg_split('//u', $hanzi, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false || empty($chars)) {
            return s($hanzi);
        }

        $colorhanzi = ($tonecoloring === self::COLOR_BOTH);
        $colorpinyin = ($tonecoloring === self::COLOR_BOTH || $tonecoloring === self::COLOR_PINYIN);
        $ishover = ($displaymode === self::DISPLAY_HOVER);

        $inner = '';
        if (count($chars) === count($syllables)) {
            if ($ishover) {
                // In hover mode, render a single <rt> per word so the floating tooltip never stacks syllables.
                $rbhtml = '';
                $rtparts = [];
                foreach ($chars as $index => $char) {
                    $syllable = $syllables[$index];
                    $toneclass = 'filter-pinyin-tone-' . $syllable['tone'];
                    $rbclass = 'filter-pinyin-rb' . ($colorhanzi ? ' ' . $toneclass : '');
                    $rbhtml .= '<span class="' . $rbclass . '">' . s($char) . '</span>';

                    if ($colorpinyin) {
                        $rtparts[] = '<span class="' . $toneclass . '">' . s($syllable['text']) . '</span>';
                    } else {
                        $rtparts[] = s($syllable['text']);
                    }
                }
                $inner = $rbhtml
                    . '<rp>(</rp>'
                    . '<rt class="filter-pinyin-rt">' . implode(' ', $rtparts) . '</rt>'
                    . '<rp>)</rp>';
            } else {
                foreach ($chars as $index => $char) {
                    $syllable = $syllables[$index];
                    $toneclass = 'filter-pinyin-tone-' . $syllable['tone'];

                    $rbclass = 'filter-pinyin-rb' . ($colorhanzi ? ' ' . $toneclass : '');
                    $rtclass = 'filter-pinyin-rt' . ($colorpinyin ? ' ' . $toneclass : '');

                    $inner .= '<span class="' . $rbclass . '">' . s($char) . '</span>'
                        . '<rp>(</rp>'
                        . '<rt class="' . $rtclass . '">' . s($syllable['text']) . '</rt>'
                        . '<rp>)</rp>';
                }
            }
        } else if (count($syllables) === 1) {
            $syllable = $syllables[0];
            $toneclass = 'filter-pinyin-tone-' . $syllable['tone'];

            $rbclass = 'filter-pinyin-rb' . ($colorhanzi ? ' ' . $toneclass : '');
            $rtclass = 'filter-pinyin-rt' . ($colorpinyin ? ' ' . $toneclass : '');

            $inner = '<span class="' . $rbclass . '">' . s($hanzi) . '</span>'
                . '<rp>(</rp>'
                . '<rt class="' . $rtclass . '">' . s($syllable['text']) . '</rt>'
                . '<rp>)</rp>';
        } else {
            $rtparts = [];
            foreach ($syllables as $syllable) {
                if ($colorpinyin) {
                    $rtparts[] = '<span class="filter-pinyin-tone-' . $syllable['tone'] . '">'
                        . s($syllable['text']) . '</span>';
                } else {
                    $rtparts[] = s($syllable['text']);
                }
            }

            $inner = '<span class="filter-pinyin-rb">' . s($hanzi) . '</span>'
                . '<rp>(</rp>'
                . '<rt class="filter-pinyin-rt">' . implode(' ', $rtparts) . '</rt>'
                . '<rp>)</rp>';
        }

        $rubyclass = 'filter-pinyin' . ($ishover ? ' filter-pinyin-hover' : '');
        $attrs = ' class="' . $rubyclass . '" lang="zh" data-filter-pinyin="1"';
        if ($colorhanzi || $colorpinyin) {
            $attrs .= ' data-filter-pinyin-colored="1"';
        }
        if ($ishover) {
            $attrs .= ' data-filter-pinyin-hover="1" tabindex="0"';
        }

        return '<ruby' . $attrs . '>' . $inner . '</ruby>';
    }

    /**
     * Apply a tone diacritic (1-4) to the appropriate vowel in a plain Pinyin syllable.
     *
     * Follows standard Hanyu Pinyin tone placement rules:
     * 1. 'a' or 'e' always takes the tone mark.
     * 2. In 'ou', 'o' takes the tone mark.
     * 3. Otherwise, the last vowel takes the tone mark (handling 'iu' and 'ui').
     *
     * @param string $base Syllable without tone number.
     * @param int $tone Tone number (1-4).
     * @return string Syllable with tone diacritic applied.
     */
    private static function apply_tone_mark(string $base, int $tone): string {
        $chars = preg_split('//u', $base, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false || empty($chars)) {
            return $base;
        }

        $targetindex = null;
        $count = count($chars);

        // Rule 1: 'a' or 'e' always receives the tone mark.
        for ($i = 0; $i < $count; $i++) {
            $lower = mb_strtolower($chars[$i], 'UTF-8');
            if ($lower === 'a' || $lower === 'e') {
                $targetindex = $i;
                break;
            }
        }

        // Rule 2: In 'ou', 'o' receives the tone mark.
        if ($targetindex === null) {
            for ($i = 0; $i < $count - 1; $i++) {
                if (
                    mb_strtolower($chars[$i], 'UTF-8') === 'o' &&
                    mb_strtolower($chars[$i + 1], 'UTF-8') === 'u'
                ) {
                    $targetindex = $i;
                    break;
                }
            }
        }

        // Rule 3: Otherwise, the last vowel receives the tone mark.
        if ($targetindex === null) {
            for ($i = $count - 1; $i >= 0; $i--) {
                if (isset(self::VOWEL_TONES[$chars[$i]])) {
                    $targetindex = $i;
                    break;
                }
            }
        }

        if ($targetindex !== null && isset(self::VOWEL_TONES[$chars[$targetindex]][$tone])) {
            $chars[$targetindex] = self::VOWEL_TONES[$chars[$targetindex]][$tone];
        }

        return implode('', $chars);
    }
}
