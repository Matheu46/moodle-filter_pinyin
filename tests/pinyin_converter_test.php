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
 * Unit tests for filter_pinyin\pinyin_converter and wordlist_parser.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_pinyin;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for Pinyin conversion, tone detection, and word list parsing.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \filter_pinyin\pinyin_converter
 * @covers     \filter_pinyin\wordlist_parser
 */
#[CoversClass(pinyin_converter::class)]
#[CoversClass(wordlist_parser::class)]
final class pinyin_converter_test extends \basic_testcase {
    /**
     * Test numbered Pinyin conversion and standard vowel priority rules.
     *
     * @dataProvider syllable_provider
     * @param string $input Raw syllable input.
     * @param string $expectedtext Expected diacritic Pinyin output.
     * @param int $expectedtone Expected tone number (1-5).
     */
    #[DataProvider('syllable_provider')]
    public function test_convert_syllable(string $input, string $expectedtext, int $expectedtone): void {
        $result = pinyin_converter::convert_syllable($input);
        $this->assertSame($expectedtext, $result['text']);
        $this->assertSame($expectedtone, $result['tone']);
    }

    /**
     * Data provider for test_convert_syllable.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function syllable_provider(): array {
        return [
            'tone 1 on a' => ['ma1', 'mā', 1],
            'tone 2 on a in compound' => ['liang2', 'liáng', 2],
            'tone 3 on e' => ['xie3', 'xiě', 3],
            'tone 4 on o in ou' => ['gou4', 'gòu', 4],
            'tone 3 on u in iu' => ['jiu3', 'jiǔ', 3],
            'tone 4 on i in ui' => ['dui4', 'duì', 4],
            'tone 4 on v -> ü' => ['lv4', 'lǜ', 4],
            'tone 3 on u: -> ü' => ['nu:3', 'nǚ', 3],
            'neutral tone 5' => ['ma5', 'ma', 5],
            'neutral tone 0' => ['de0', 'de', 5],
            'neutral without number' => ['le', 'le', 5],
            'existing diacritic tone 3' => ['hǎo', 'hǎo', 3],
            'capitalized syllable' => ['Zhong1', 'Zhōng', 1],
        ];
    }

    /**
     * Test parsing readings with spaces, concatenated numbered syllables, and apostrophes.
     */
    public function test_parse_reading(): void {
        $spaced = pinyin_converter::parse_reading('ni3 hao3');
        $this->assertCount(2, $spaced);
        $this->assertSame('nǐ', $spaced[0]['text']);
        $this->assertSame(3, $spaced[0]['tone']);
        $this->assertSame('hǎo', $spaced[1]['text']);
        $this->assertSame(3, $spaced[1]['tone']);

        $concat = pinyin_converter::parse_reading('zhong1guo2');
        $this->assertCount(2, $concat);
        $this->assertSame('zhōng', $concat[0]['text']);
        $this->assertSame(1, $concat[0]['tone']);
        $this->assertSame('guó', $concat[1]['text']);
        $this->assertSame(2, $concat[1]['tone']);

        $apostrophe = pinyin_converter::parse_reading("Xi1'an1");
        $this->assertCount(2, $apostrophe);
        $this->assertSame('Xī', $apostrophe[0]['text']);
        $this->assertSame('ān', $apostrophe[1]['text']);
    }

    /**
     * Test word list parsing, merging, local override, and longest-first sorting.
     */
    public function test_wordlist_parser(): void {
        $siteraw = "# Comment line\n\n中|zhong1\n中国=zhong1 guo2\n中国人|zhong1 guo2 ren2\n";
        $localraw = "中国|zhōng guó\n你好|ni3 hao3\n";

        $site = wordlist_parser::parse($siteraw);
        $local = wordlist_parser::parse($localraw);
        $merged = wordlist_parser::merge_and_sort($site, $local);

        $this->assertSame(['中国人', '中国', '你好', '中'], array_keys($merged));
        $this->assertSame('zhōng guó', $merged['中国']);
        $this->assertSame('ni3 hao3', $merged['你好']);
    }
}
