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
 * Admin settings for filter_pinyin.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configcheckbox(
        'filter_pinyin/enableinline',
        get_string('enableinline', 'filter_pinyin'),
        get_string('enableinline_desc', 'filter_pinyin'),
        1
    ));

    $dictoptions = [
        \filter_pinyin\dictionary::MODE_OFF => get_string('dictionarymode_off', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_ALL => get_string('dictionarymode_all', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_HSK2 => get_string('dictionarymode_hsk2', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_HSK3 => get_string('dictionarymode_hsk3', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_HSK4 => get_string('dictionarymode_hsk4', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_HSK5 => get_string('dictionarymode_hsk5', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_HSK6 => get_string('dictionarymode_hsk6', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_HSK7 => get_string('dictionarymode_hsk7', 'filter_pinyin'),
    ];

    $settings->add(new admin_setting_configselect(
        'filter_pinyin/dictionarymode',
        get_string('dictionarymode', 'filter_pinyin'),
        get_string('dictionarymode_desc', 'filter_pinyin'),
        \filter_pinyin\dictionary::MODE_ALL,
        $dictoptions
    ));

    $displayoptions = [
        \filter_pinyin\pinyin_converter::DISPLAY_ALWAYS => get_string('displaymode_always', 'filter_pinyin'),
        \filter_pinyin\pinyin_converter::DISPLAY_HOVER => get_string('displaymode_hover', 'filter_pinyin'),
        \filter_pinyin\pinyin_converter::DISPLAY_FIRST => get_string('displaymode_first', 'filter_pinyin'),
    ];

    $settings->add(new admin_setting_configselect(
        'filter_pinyin/displaymode',
        get_string('displaymode', 'filter_pinyin'),
        get_string('displaymode_desc', 'filter_pinyin'),
        \filter_pinyin\pinyin_converter::DISPLAY_ALWAYS,
        $displayoptions
    ));

    $settings->add(new admin_setting_configcheckbox(
        'filter_pinyin/showtoggle',
        get_string('showtoggle', 'filter_pinyin'),
        get_string('showtoggle_desc', 'filter_pinyin'),
        1
    ));

    $positionoptions = [
        'bottom-left' => get_string('toggleposition_bottom_left', 'filter_pinyin'),
        'bottom-right' => get_string('toggleposition_bottom_right', 'filter_pinyin'),
        'bottom-center' => get_string('toggleposition_bottom_center', 'filter_pinyin'),
        'top-left' => get_string('toggleposition_top_left', 'filter_pinyin'),
        'top-right' => get_string('toggleposition_top_right', 'filter_pinyin'),
    ];

    $settings->add(new admin_setting_configselect(
        'filter_pinyin/toggleposition',
        get_string('toggleposition', 'filter_pinyin'),
        get_string('toggleposition_desc', 'filter_pinyin'),
        'bottom-left',
        $positionoptions
    ));

    $toneoptions = [
        \filter_pinyin\pinyin_converter::COLOR_BOTH => get_string('tonecoloring_both', 'filter_pinyin'),
        \filter_pinyin\pinyin_converter::COLOR_PINYIN => get_string('tonecoloring_pinyin', 'filter_pinyin'),
        \filter_pinyin\pinyin_converter::COLOR_NONE => get_string('tonecoloring_none', 'filter_pinyin'),
    ];

    $settings->add(new admin_setting_configselect(
        'filter_pinyin/tonecoloring',
        get_string('tonecoloring', 'filter_pinyin'),
        get_string('tonecoloring_desc', 'filter_pinyin'),
        \filter_pinyin\pinyin_converter::COLOR_BOTH,
        $toneoptions
    ));

    $settings->add(new admin_setting_configtextarea(
        'filter_pinyin/customwordlist',
        get_string('customwordlist', 'filter_pinyin'),
        get_string('customwordlist_desc', 'filter_pinyin'),
        '',
        PARAM_RAW,
        60,
        10
    ));
}
