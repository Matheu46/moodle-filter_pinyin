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
 * Local filter settings form for filter_pinyin (per category, course, or activity).
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Local settings form for the Chinese Pinyin filter.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pinyin_filter_local_settings_form extends filter_local_settings_form {
    /**
     * Define local form fields for this context.
     *
     * @param MoodleQuickForm $mform The form instance.
     */
    protected function definition_inner($mform) {
        $toneoptions = [
            '' => get_string('inheritdefault', 'filter_pinyin'),
            \filter_pinyin\pinyin_converter::COLOR_BOTH => get_string('tonecoloring_both', 'filter_pinyin'),
            \filter_pinyin\pinyin_converter::COLOR_PINYIN => get_string('tonecoloring_pinyin', 'filter_pinyin'),
            \filter_pinyin\pinyin_converter::COLOR_NONE => get_string('tonecoloring_none', 'filter_pinyin'),
        ];

        $mform->addElement(
            'select',
            'tonecoloring',
            get_string('tonecoloring', 'filter_pinyin'),
            $toneoptions
        );
        $mform->setType('tonecoloring', PARAM_ALPHA);

        $mform->addElement(
            'textarea',
            'customwordlist',
            get_string('localcustomwordlist', 'filter_pinyin'),
            ['rows' => 8, 'cols' => 60]
        );
        $mform->setType('customwordlist', PARAM_RAW);
        $mform->addHelpButton('customwordlist', 'localcustomwordlist', 'filter_pinyin');
    }
}
