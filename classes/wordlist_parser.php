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
 * Custom word list parser for filter_pinyin.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_pinyin;

/**
 * Parses and merges custom Hanzi-to-Pinyin word lists.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wordlist_parser {
    /**
     * Parse a multiline word list into a map of Hanzi => Pinyin.
     *
     * Supported line formats:
     * - "你好|ni3 hao3"
     * - "你好=nǐ hǎo"
     * Lines starting with '#' and blank lines are ignored.
     *
     * @param string $raw Raw multiline word list text.
     * @return array<string, string> Associative array mapping Hanzi strings to Pinyin readings.
     */
    public static function parse(string $raw): array {
        if (trim($raw) === '') {
            return [];
        }

        $entries = [];
        $lines = preg_split('/\R/u', $raw);
        if ($lines === false) {
            return [];
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = preg_split('/[|=]/u', $line, 2);
            if ($parts === false || count($parts) !== 2) {
                continue;
            }

            $hanzi = trim($parts[0]);
            $reading = trim($parts[1]);

            if ($hanzi !== '' && $reading !== '') {
                $entries[$hanzi] = $reading;
            }
        }

        return $entries;
    }

    /**
     * Merge site and local word lists (local overrides site) and sort longest keys first.
     *
     * @param array<string, string> $siteentries Site-level word list entries.
     * @param array<string, string> $localentries Local context word list entries.
     * @return array<string, string> Merged entries sorted by character length descending.
     */
    public static function merge_and_sort(array $siteentries, array $localentries): array {
        $merged = array_merge($siteentries, $localentries);

        uksort($merged, static function (string $a, string $b): int {
            $lena = mb_strlen($a, 'UTF-8');
            $lenb = mb_strlen($b, 'UTF-8');
            if ($lena === $lenb) {
                return strcmp($a, $b);
            }
            return $lenb <=> $lena;
        });

        return $merged;
    }
}
