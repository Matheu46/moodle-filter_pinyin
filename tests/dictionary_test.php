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
 * Unit and integration tests for filter_pinyin\dictionary.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_pinyin;

/**
 * Tests for the local offline HSK dictionary and segmentation.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \filter_pinyin\dictionary
 */
final class dictionary_test extends \advanced_testcase {
    /**
     * Test that the bundled dictionary loads with both Simplified and Traditional entries.
     */
    public function test_dictionary_loads_simplified_and_traditional(): void {
        $this->resetAfterTest(true);

        $data = dictionary::load();
        $this->assertGreaterThan(10000, count($data['entries']));
        $this->assertGreaterThanOrEqual(4, $data['maxlen']);
        $this->assertArrayHasKey('学习', $data['entries']);
        $this->assertArrayHasKey('學習', $data['entries']);
        $this->assertArrayHasKey('阿拉伯语', $data['entries']);
        $this->assertArrayHasKey('阿拉伯語', $data['entries']);
        // Primary readings for common heteronyms follow Unihan kMandarin.
        $this->assertSame('shuō', $data['entries']['说'][0]);
        $this->assertSame('xíng', $data['entries']['行'][0]);
        $this->assertSame('kàn', $data['entries']['看'][0]);
    }

    /**
     * Test automatic annotation in text_filter with HSK level filtering.
     */
    public function test_hsk_level_filtering(): void {
        $this->resetAfterTest(true);

        // Sentence mixing beginner HSK 1 words with an advanced HSK 7 word.
        $input = '<p>我学习阿拉伯语。</p>';

        $allfilter = new text_filter(\context_system::instance(), [
            'dictionarymode' => dictionary::MODE_ALL,
        ]);
        $outall = $allfilter->filter($input);
        $this->assertStringContainsString('>wǒ</rt>', $outall);
        $this->assertStringContainsString('>xué</rt>', $outall);
        $this->assertStringContainsString('>Ā</rt>', $outall);

        // When filtering to HSK 7+, HSK 1 words ("我", "学习") must NOT be annotated.
        $hsk7filter = new text_filter(\context_system::instance(), [
            'dictionarymode' => dictionary::MODE_HSK7,
        ]);
        $outhsk7 = $hsk7filter->filter($input);
        $this->assertStringNotContainsString('>wǒ</rt>', $outhsk7);
        $this->assertStringNotContainsString('>xué</rt>', $outhsk7);
        $this->assertStringContainsString('<p>我学习<ruby', $outhsk7);
        $this->assertStringContainsString('>Ā</rt>', $outhsk7);

        // Disabled mode leaves raw Hanzi untouched.
        $offfilter = new text_filter(\context_system::instance(), [
            'dictionarymode' => dictionary::MODE_OFF,
        ]);
        $this->assertSame($input, $offfilter->filter($input));
    }

    /**
     * Test that inline markup and custom word lists take precedence over the automatic dictionary.
     */
    public function test_precedence_over_dictionary(): void {
        $this->resetAfterTest(true);

        $filter = new text_filter(\context_system::instance(), [
            'dictionarymode' => dictionary::MODE_ALL,
            'customwordlist' => '行|hang2',
        ]);

        // Dictionary defaults "行" to "xíng", custom wordlist overrides to "háng", inline overrides to "xìng".
        $output = $filter->filter('<p>行 {行|xing4}</p>');
        $this->assertStringContainsString('>háng</rt>', $output);
        $this->assertStringContainsString('>xìng</rt>', $output);
        $this->assertStringNotContainsString('>xíng</rt>', $output);
    }

    /**
     * Test that dictionary annotation respects first-occurrence display mode.
     */
    public function test_dictionary_first_occurrence_mode(): void {
        $this->resetAfterTest(true);

        $filter = new text_filter(\context_system::instance(), [
            'dictionarymode' => dictionary::MODE_ALL,
            'displaymode' => pinyin_converter::DISPLAY_FIRST,
        ]);

        $output = $filter->filter('<p>学习，再学习。</p>');
        $this->assertSame(1, substr_count($output, '>xué</rt>'));
        $this->assertStringContainsString('学习。</p>', $output);
    }
}
