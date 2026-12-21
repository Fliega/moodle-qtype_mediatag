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
 * Site defaults for media timestamp annotation questions.
 *
 * Defaults apply to new questions only; saved questions keep their own values.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\admin\setting_number;

defined('MOODLE_INTERNAL') || die();

// Site-wide tag presets. Category presets are managed from each category's settings menu.
$ADMIN->add('qtypesettings', new admin_externalpage(
    'qtype_mediatag_presets',
    new lang_string('presetssite', 'qtype_mediatag'),
    new moodle_url('/question/type/mediatag/presets.php'),
    'qtype/mediatag:managepresets'
));

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'qtype_mediatag/gradingdefaults',
        get_string('settingsgradingdefaults', 'qtype_mediatag'),
        get_string('settingsgradingdefaults_desc', 'qtype_mediatag')
    ));

    $settings->add(new setting_number(
        'qtype_mediatag/tiouthreshold',
        get_string('tiouthreshold', 'qtype_mediatag'),
        get_string('settingtiouthreshold_desc', 'qtype_mediatag'),
        0.5,
        0.01,
        1
    ));
    $settings->add(new setting_number(
        'qtype_mediatag/tagpartial',
        get_string('tagpartial', 'qtype_mediatag'),
        get_string('settingtagpartial_desc', 'qtype_mediatag'),
        0.5,
        0,
        1
    ));
    $settings->add(new setting_number(
        'qtype_mediatag/fppenalty',
        get_string('fppenalty', 'qtype_mediatag'),
        get_string('settingfppenalty_desc', 'qtype_mediatag'),
        0.25,
        0,
        1
    ));
    $settings->add(new setting_number(
        'qtype_mediatag/strictwindow',
        get_string('strictwindow', 'qtype_mediatag'),
        get_string('settingstrictwindow_desc', 'qtype_mediatag'),
        1,
        0,
        60
    ));
    $settings->add(new setting_number(
        'qtype_mediatag/maxwindow',
        get_string('maxwindow', 'qtype_mediatag'),
        get_string('settingmaxwindow_desc', 'qtype_mediatag'),
        3,
        0,
        120
    ));
    $settings->add(new setting_number(
        'qtype_mediatag/maxmarkers',
        get_string('maxmarkers', 'qtype_mediatag'),
        get_string('settingmaxmarkers_desc', 'qtype_mediatag'),
        20,
        1,
        100,
        true
    ));

    $settings->add(new admin_setting_heading(
        'qtype_mediatag/playerdefaults',
        get_string('settingsplayer', 'qtype_mediatag'),
        ''
    ));
    $settings->add(new setting_number(
        'qtype_mediatag/waveformmaxmb',
        get_string('settingwaveformmaxmb', 'qtype_mediatag'),
        get_string('settingwaveformmaxmb_desc', 'qtype_mediatag'),
        50,
        0,
        500,
        true
    ));
}
