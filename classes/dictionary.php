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
 * Local offline Chinese dictionary with HSK level filtering and longest-match segmentation.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_pinyin;

/**
 * Loads the bundled HSK dictionary and annotates Chinese text runs using longest-match segmentation.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dictionary {
    /** @var string Dictionary mode: disabled (manual inline and custom word lists only). */
    public const MODE_OFF = 'off';

    /** @var string Dictionary mode: annotate all dictionary words (HSK 1+). */
    public const MODE_ALL = 'all';

    /** @var string Dictionary mode: annotate HSK 2 and above (skip HSK 1). */
    public const MODE_HSK2 = 'hsk2';

    /** @var string Dictionary mode: annotate HSK 3 and above (skip HSK 1-2). */
    public const MODE_HSK3 = 'hsk3';

    /** @var string Dictionary mode: annotate HSK 4 and above (skip HSK 1-3). */
    public const MODE_HSK4 = 'hsk4';

    /** @var string Dictionary mode: annotate HSK 5 and above (skip HSK 1-4). */
    public const MODE_HSK5 = 'hsk5';

    /** @var string Dictionary mode: annotate HSK 6 and above (skip HSK 1-5). */
    public const MODE_HSK6 = 'hsk6';

    /** @var string Dictionary mode: annotate HSK 7-9 only (skip HSK 1-6). */
    public const MODE_HSK7 = 'hsk7';

    /** @var array<string, int|null> Map of dictionary mode keys to minimum HSK level (null = off). */
    private const MODE_TO_MIN_HSK = [
        self::MODE_OFF => null,
        self::MODE_ALL => 1,
        self::MODE_HSK2 => 2,
        self::MODE_HSK3 => 3,
        self::MODE_HSK4 => 4,
        self::MODE_HSK5 => 5,
        self::MODE_HSK6 => 6,
        self::MODE_HSK7 => 7,
    ];

    /** @var array{maxlen: int, entries: array<string, array{0: string, 1: int}>}|null In-memory cache. */
    private static ?array $data = null;

    /**
     * Get the list of valid dictionary mode keys.
     *
     * @return string[]
     */
    public static function get_valid_modes(): array {
        return array_keys(self::MODE_TO_MIN_HSK);
    }

    /**
     * Resolve a dictionary mode key to the minimum HSK level to annotate.
     *
     * @param string $mode Dictionary mode constant.
     * @return int|null Minimum HSK level (1-7), or null when dictionary is disabled.
     */
    public static function get_min_hsk_level(string $mode): ?int {
        return self::MODE_TO_MIN_HSK[$mode] ?? null;
    }

    /**
     * Load the compiled local dictionary (cached in memory and MUC application cache).
     *
     * @return array{maxlen: int, entries: array<string, array{0: string, 1: int}>}
     */
    public static function load(): array {
        if (self::$data !== null) {
            return self::$data;
        }

        $cache = \cache::make('filter_pinyin', 'dictionary');
        $cached = $cache->get('dict_v1');
        if (is_array($cached) && isset($cached['maxlen'], $cached['entries'])) {
            self::$data = $cached;
            return self::$data;
        }

        $path = __DIR__ . '/../data/dictionary.json';
        if (!is_readable($path)) {
            self::$data = ['maxlen' => 1, 'entries' => []];
            return self::$data;
        }

        $json = file_get_contents($path);
        $decoded = ($json !== false) ? json_decode($json, true) : null;
        if (!is_array($decoded) || !isset($decoded['maxlen'], $decoded['entries'])) {
            self::$data = ['maxlen' => 1, 'entries' => []];
            return self::$data;
        }

        self::$data = [
            'maxlen' => (int) $decoded['maxlen'],
            'entries' => $decoded['entries'],
        ];
        $cache->set('dict_v1', self::$data);

        return self::$data;
    }

    /**
     * Annotate contiguous Hanzi runs in a plain text node using forward maximum-matching.
     *
     * @param string $text Plain text node (outside HTML tags and existing ruby blocks).
     * @param int $minhsk Minimum HSK level to annotate (1-7).
     * @param string $tonecoloring Tone coloring mode.
     * @param string $displaymode Display mode (always, hover, first).
     * @param array<string, bool> $seen Words already annotated in the current text block (for first-occurrence mode).
     * @return string Annotated HTML fragment.
     */
    public static function annotate_text(
        string $text,
        int $minhsk,
        string $tonecoloring,
        string $displaymode,
        array &$seen
    ): string {
        if (preg_match('/\p{Han}/u', $text) !== 1) {
            return $text;
        }

        $dict = self::load();
        $entries = $dict['entries'];
        $maxlen = $dict['maxlen'];

        if (empty($entries)) {
            return $text;
        }

        return preg_replace_callback(
            '/\p{Han}+/u',
            static function (array $matches) use ($entries, $maxlen, $minhsk, $tonecoloring, $displaymode, &$seen): string {
                $chars = preg_split('//u', $matches[0], -1, PREG_SPLIT_NO_EMPTY);
                if ($chars === false) {
                    return $matches[0];
                }

                $len = count($chars);
                $output = '';
                $i = 0;

                while ($i < $len) {
                    $matched = false;
                    $maxtry = min($maxlen, $len - $i);

                    for ($try = $maxtry; $try >= 1; $try--) {
                        $slice = implode('', array_slice($chars, $i, $try));
                        if (!isset($entries[$slice])) {
                            continue;
                        }

                        [$reading, $level] = $entries[$slice];
                        if ($level >= $minhsk) {
                            if ($displaymode === pinyin_converter::DISPLAY_FIRST) {
                                if (isset($seen[$slice])) {
                                    $output .= $slice;
                                } else {
                                    $seen[$slice] = true;
                                    $output .= pinyin_converter::render_ruby($slice, $reading, $tonecoloring, $displaymode);
                                }
                            } else {
                                $output .= pinyin_converter::render_ruby($slice, $reading, $tonecoloring, $displaymode);
                            }
                        } else {
                            // Word is known to be below the target HSK threshold: keep plain without splitting.
                            $output .= $slice;
                        }

                        $i += $try;
                        $matched = true;
                        break;
                    }

                    if (!$matched) {
                        $output .= $chars[$i];
                        $i++;
                    }
                }

                return $output;
            },
            $text
        ) ?? $text;
    }
}
