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
        $dictoptions = [
            '' => get_string('inheritdefault', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_OFF => get_string('dictionarymode_off', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_ALL => get_string('dictionarymode_all', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_HSK2 => get_string('dictionarymode_hsk2', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_HSK3 => get_string('dictionarymode_hsk3', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_HSK4 => get_string('dictionarymode_hsk4', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_HSK5 => get_string('dictionarymode_hsk5', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_HSK6 => get_string('dictionarymode_hsk6', 'filter_pinyin'),
            \filter_pinyin\dictionary::MODE_HSK7 => get_string('dictionarymode_hsk7', 'filter_pinyin'),
        ];

        $mform->addElement(
            'select',
            'dictionarymode',
            get_string('dictionarymode', 'filter_pinyin'),
            $dictoptions
        );
        $mform->setType('dictionarymode', PARAM_ALPHANUM);

        $displayoptions = [
            '' => get_string('inheritdefault', 'filter_pinyin'),
            \filter_pinyin\pinyin_converter::DISPLAY_ALWAYS => get_string('displaymode_always', 'filter_pinyin'),
            \filter_pinyin\pinyin_converter::DISPLAY_HOVER => get_string('displaymode_hover', 'filter_pinyin'),
            \filter_pinyin\pinyin_converter::DISPLAY_FIRST => get_string('displaymode_first', 'filter_pinyin'),
        ];

        $mform->addElement(
            'select',
            'displaymode',
            get_string('displaymode', 'filter_pinyin'),
            $displayoptions
        );
        $mform->setType('displaymode', PARAM_ALPHA);

        $toggleoptions = [
            '' => get_string('inheritdefault', 'filter_pinyin'),
            '1' => get_string('enabled', 'filter_pinyin'),
            '0' => get_string('disabled', 'filter_pinyin'),
        ];

        $mform->addElement(
            'select',
            'showtoggle',
            get_string('showtoggle', 'filter_pinyin'),
            $toggleoptions
        );
        $mform->setType('showtoggle', PARAM_ALPHANUM);

        $positionoptions = [
            '' => get_string('inheritdefault', 'filter_pinyin'),
            'bottom-left' => get_string('toggleposition_bottom_left', 'filter_pinyin'),
            'bottom-right' => get_string('toggleposition_bottom_right', 'filter_pinyin'),
            'bottom-center' => get_string('toggleposition_bottom_center', 'filter_pinyin'),
            'top-left' => get_string('toggleposition_top_left', 'filter_pinyin'),
            'top-right' => get_string('toggleposition_top_right', 'filter_pinyin'),
        ];

        $mform->addElement(
            'select',
            'toggleposition',
            get_string('toggleposition', 'filter_pinyin'),
            $positionoptions
        );
        $mform->setType('toggleposition', PARAM_ALPHANUMEXT);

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
