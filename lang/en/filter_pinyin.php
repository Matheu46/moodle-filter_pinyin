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
 * English language strings for filter_pinyin.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['customwordlist'] = 'Custom word list';
$string['customwordlist_desc'] = 'Enter one word per line using the format <code>汉字|pinyin</code> or <code>汉字=pinyin</code> (for example, <code>你好|ni3 hao3</code> or <code>中文|zhōng wén</code>). Lines starting with <code>#</code> are ignored. Local course or activity entries override site entries for the same characters.';
$string['dictionarymode'] = 'Automatic HSK dictionary';
$string['dictionarymode_all'] = 'All dictionary words (HSK 1+)';
$string['dictionarymode_desc'] = 'Automatically annotate Chinese words using the bundled offline HSK dictionary. Inline markup and custom word lists always take priority over dictionary entries.';
$string['dictionarymode_hsk2'] = 'HSK 2 and above (skip HSK 1)';
$string['dictionarymode_hsk3'] = 'HSK 3 and above (skip HSK 1–2)';
$string['dictionarymode_hsk4'] = 'HSK 4 and above (skip HSK 1–3)';
$string['dictionarymode_hsk5'] = 'HSK 5 and above (skip HSK 1–4)';
$string['dictionarymode_hsk6'] = 'HSK 6 and above (skip HSK 1–5)';
$string['dictionarymode_hsk7'] = 'HSK 7–9 only (skip HSK 1–6)';
$string['dictionarymode_off'] = 'Disabled (inline & custom word lists only)';
$string['disabled'] = 'Disabled';
$string['displaymode'] = 'Display mode';
$string['displaymode_always'] = 'Always show Pinyin';
$string['displaymode_desc'] = 'Choose how Pinyin annotations are displayed above Chinese characters.';
$string['displaymode_first'] = 'Show Pinyin on first occurrence only';
$string['displaymode_hover'] = 'Show Pinyin on hover or tap';
$string['enabled'] = 'Enabled';
$string['enableinline'] = 'Enable inline markup';
$string['enableinline_desc'] = 'Convert inline markup such as <code>{你好|ni3 hao3}</code> or <code>{你好|nǐ hǎo}</code> into HTML ruby annotations.';
$string['filtername'] = 'Chinese Pinyin';
$string['inheritdefault'] = 'Use site default';
$string['localcustomwordlist'] = 'Additional word list';
$string['localcustomwordlist_help'] = 'Add course or activity specific entries using one entry per line: <code>汉字|pinyin</code> or <code>汉字=pinyin</code>. Entries defined here override the site word list for the same characters.';
$string['privacy:metadata'] = 'The Chinese Pinyin filter plugin does not store any personal data.';
$string['showtoggle'] = 'Show reader toggle bar';
$string['showtoggle_desc'] = 'Display a compact floating toggle bar on pages with annotated Chinese text so learners can show or hide Pinyin and tone colors.';
$string['togglepinyin'] = 'Pinyin';
$string['togglepinyin_aria'] = 'Toggle Pinyin annotations';
$string['toggleposition'] = 'Reader toggle bar position';
$string['toggleposition_bottom_center'] = 'Bottom center';
$string['toggleposition_bottom_left'] = 'Bottom left';
$string['toggleposition_bottom_right'] = 'Bottom right';
$string['toggleposition_desc'] = 'Choose where the floating reader toggle bar is anchored on the page.';
$string['toggleposition_top_left'] = 'Top left';
$string['toggleposition_top_right'] = 'Top right';
$string['toggletonecolors'] = 'Tones';
$string['toggletonecolors_aria'] = 'Toggle tone colors';
$string['toggletoolbar_aria'] = 'Chinese Pinyin reading controls';
$string['tonecoloring'] = 'Tone coloring';
$string['tonecoloring_both'] = 'Color both characters and Pinyin';
$string['tonecoloring_desc'] = 'Apply distinct CSS tone colors (1st through 4th tone and neutral tone) to annotated Chinese text.';
$string['tonecoloring_none'] = 'No tone colors';
$string['tonecoloring_pinyin'] = 'Color Pinyin only';
