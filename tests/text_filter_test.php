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
 * Unit tests for filter_pinyin\text_filter.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_pinyin;

/**
 * Integration tests for the Chinese Pinyin text filter.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \filter_pinyin\text_filter
 */
final class text_filter_test extends \advanced_testcase {
    /**
     * Test inline markup conversion with numbered and diacritic Pinyin.
     */
    public function test_inline_markup(): void {
        $this->resetAfterTest(true);

        $filter = new text_filter(\context_system::instance(), []);
        $output = $filter->filter('<p>Olá {你好|ni3 hao3}!</p>');

        $this->assertStringContainsString('<ruby class="filter-pinyin" lang="zh" data-filter-pinyin="1"', $output);
        $this->assertStringContainsString('<span class="filter-pinyin-rb filter-pinyin-tone-3">你</span>', $output);
        $this->assertStringContainsString('<rt class="filter-pinyin-rt filter-pinyin-tone-3">nǐ</rt>', $output);
        $this->assertStringContainsString('<span class="filter-pinyin-rb filter-pinyin-tone-3">好</span>', $output);
        $this->assertStringContainsString('<rt class="filter-pinyin-rt filter-pinyin-tone-3">hǎo</rt>', $output);
    }

    /**
     * Test tone coloring modes (both, pinyin, none) and local override.
     */
    public function test_tone_coloring_modes(): void {
        $this->resetAfterTest(true);
        set_config('tonecoloring', pinyin_converter::COLOR_BOTH, 'filter_pinyin');

        $pinyinonly = new text_filter(\context_system::instance(), [
            'tonecoloring' => pinyin_converter::COLOR_PINYIN,
        ]);
        $out = $pinyinonly->filter('{中|zhong1}');
        $this->assertStringContainsString('<span class="filter-pinyin-rb">中</span>', $out);
        $this->assertStringContainsString('<rt class="filter-pinyin-rt filter-pinyin-tone-1">zhōng</rt>', $out);

        $nocolor = new text_filter(\context_system::instance(), [
            'tonecoloring' => pinyin_converter::COLOR_NONE,
        ]);
        $outnone = $nocolor->filter('{中|zhong1}');
        $this->assertStringNotContainsString('filter-pinyin-tone-', $outnone);
    }

    /**
     * Test custom word list matching with longest-match priority and no double annotation.
     */
    public function test_custom_wordlist_and_local_override(): void {
        $this->resetAfterTest(true);
        set_config('customwordlist', "中国|zhong1 guo2\n中国人|zhong1 guo2 ren2", 'filter_pinyin');

        $filter = new text_filter(\context_system::instance(), [
            'customwordlist' => '你好|ni3 hao3',
        ]);

        $output = $filter->filter('<p>你好，我是中国人。{中国|zhong1 guo2}</p>');

        // Longest match "中国人" should be annotated as a single ruby element.
        $this->assertStringContainsString('>nǐ</rt>', $output);
        $this->assertStringContainsString('>rén</rt>', $output);
        // Inline ruby must not be double-wrapped by wordlist pass.
        $this->assertStringNotContainsString('<ruby class="filter-pinyin" lang="zh"><ruby', $output);
    }

    /**
     * Test that HTML tags, attributes, code blocks, scripts, and existing ruby tags are untouched.
     */
    public function test_html_and_protected_tags_preserved(): void {
        $this->resetAfterTest(true);
        set_config('customwordlist', '你好|ni3 hao3', 'filter_pinyin');

        $filter = new text_filter(\context_system::instance(), []);
        $input = '<p title="你好"><code>{你好|ni3 hao3}</code> <ruby>你好<rt>custom</rt></ruby>'
            . ' <code><ruby>你好<rt>x</rt></ruby> 你好</code></p>';
        $output = $filter->filter($input);

        $this->assertSame($input, $output);
    }

    /**
     * Test that special HTML characters inside inline markup are properly escaped.
     */
    public function test_xss_escaping(): void {
        $this->resetAfterTest(true);

        $filter = new text_filter(\context_system::instance(), []);
        $output = $filter->filter('{你"好|ni3"onmouseover=alert(1)}');

        $this->assertStringNotContainsString('"onmouseover=', $output);
        $this->assertStringContainsString('&quot;', $output);
    }

    /**
     * Test that course-level filter_config settings cascade down into module (activity) contexts.
     */
    public function test_course_config_inherits_into_module_context(): void {
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $coursecontext = \context_course::instance($course->id);
        $modulecontext = \context_module::instance($forum->cmid);

        // Save word list and tone coloring at the course level.
        filter_set_local_config('pinyin', $coursecontext->id, 'customwordlist', '学生|xue2 sheng1');
        filter_set_local_config('pinyin', $coursecontext->id, 'tonecoloring', pinyin_converter::COLOR_PINYIN);

        // Filter runs inside the forum (module) context with empty direct localconfig.
        $filter = new text_filter($modulecontext, []);
        $output = $filter->filter('<p>我是学生。</p>');

        $this->assertStringContainsString('<span class="filter-pinyin-rb">学</span>', $output);
        $this->assertStringContainsString('<rt class="filter-pinyin-rt filter-pinyin-tone-2">xué</rt>', $output);
        $this->assertStringContainsString('<rt class="filter-pinyin-rt filter-pinyin-tone-1">shēng</rt>', $output);

        // Activity-level localconfig should override the course setting for the same word.
        $overridefilter = new text_filter($modulecontext, [
            'customwordlist' => '学生|xue2 sheng5',
            'tonecoloring' => pinyin_converter::COLOR_BOTH,
        ]);
        $overridden = $overridefilter->filter('<p>学生</p>');

        $this->assertStringContainsString('<span class="filter-pinyin-rb filter-pinyin-tone-5">生</span>', $overridden);
        $this->assertStringContainsString('<rt class="filter-pinyin-rt filter-pinyin-tone-5">sheng</rt>', $overridden);
    }

    /**
     * Test hover display mode adds hover class, data attribute, and keyboard tabindex.
     */
    public function test_display_mode_hover(): void {
        $this->resetAfterTest(true);

        $filter = new text_filter(\context_system::instance(), [
            'displaymode' => pinyin_converter::DISPLAY_HOVER,
        ]);

        $output = $filter->filter('<p>{你好|ni3 hao3}</p>');
        $this->assertStringContainsString('class="filter-pinyin filter-pinyin-hover"', $output);
        $this->assertStringContainsString('data-filter-pinyin-hover="1"', $output);
        $this->assertStringContainsString('tabindex="0"', $output);
        // Hover mode emits a single <rt> per word so the floating tooltip does not stack syllables.
        $this->assertSame(1, substr_count($output, '<rt '));
        $this->assertStringContainsString('>nǐ</span> <span class="filter-pinyin-tone-3">hǎo</span></rt>', $output);
    }

    /**
     * Test first-occurrence-only display mode annotates each word only once per text block.
     */
    public function test_display_mode_first_occurrence(): void {
        $this->resetAfterTest(true);
        set_config('customwordlist', '你好|ni3 hao3', 'filter_pinyin');

        $filter = new text_filter(\context_system::instance(), [
            'displaymode' => pinyin_converter::DISPLAY_FIRST,
            'dictionarymode' => dictionary::MODE_OFF,
        ]);

        $output = $filter->filter('<p>你好，世界！再说一次：你好。</p>');
        $this->assertSame(1, substr_count($output, '<ruby'));
        $this->assertStringContainsString('再说一次：你好。', $output);
    }

    /**
     * Test that setup() resolves toggle position and visibility from $page->context cascade
     * even when first invoked for context_system (e.g. navbar/header filtering).
     */
    public function test_setup_uses_page_context_cascade(): void {
        $this->resetAfterTest(true);

        set_config('showtoggle', 1, 'filter_pinyin');
        set_config('toggleposition', 'bottom-left', 'filter_pinyin');

        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $coursecontext = \context_course::instance($course->id);
        $modulecontext = \context_module::instance($forum->cmid);
        $systemcontext = \context_system::instance();

        // Course overrides site defaults.
        filter_set_local_config('pinyin', $coursecontext->id, 'toggleposition', 'top-right');
        filter_set_local_config('pinyin', $coursecontext->id, 'showtoggle', '0');

        $page = new \moodle_page();
        $page->set_context($modulecontext);

        // Simulate Moodle invoking setup() first in system context for header/navbar strings.
        $systemfilter = new text_filter($systemcontext, []);
        $systemfilter->setup($page, $systemcontext);

        $endcode = $page->requires->get_end_code();
        $this->assertStringContainsString('filter_pinyin/toggle', $endcode);
        $this->assertStringContainsString('M.util.js_complete', $endcode);
        $this->assertStringContainsString('amd.init(false, "top-right")', $endcode);

        // Activity-level config should override the course config on a fresh request/page.
        filter_set_local_config('pinyin', $modulecontext->id, 'toggleposition', 'bottom-center');
        filter_set_local_config('pinyin', $modulecontext->id, 'showtoggle', '1');
        \cache::make_from_params(\cache_store::MODE_REQUEST, 'filter_pinyin', 'parentconfig')->purge();

        $page2 = new \moodle_page();
        $page2->set_context($modulecontext);
        $systemfilter->setup($page2, $systemcontext);

        $endcode2 = $page2->requires->get_end_code();
        $this->assertStringContainsString('amd.init(true, "bottom-center")', $endcode2);
    }
}
