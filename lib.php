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
 * Serves the files of the media timestamp annotation question type.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Serve the media, captions and feedback files of a question.
 *
 * Access is decided by the question engine through question_pluginfile(), which calls
 * qtype_mediatag_question::check_file_access() for the attempt in the URL.
 *
 * @param stdClass $course Course record.
 * @param stdClass|null $cm Course module record.
 * @param context $context Context of the file.
 * @param string $filearea File area.
 * @param array $args Remaining path arguments.
 * @param bool $forcedownload Whether to force a download.
 * @param array $options Additional options affecting the file serving.
 * @return void The file is sent and the script ends, or a not found error is shown.
 */
function qtype_mediatag_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []): void {
    global $CFG;
    require_once($CFG->libdir . '/questionlib.php');
    // Media must support byte ranges so players can seek; send_stored_file() handles Range requests.
    question_pluginfile($course, $context, 'qtype_mediatag', $filearea, $args, $forcedownload, $options);
}

/**
 * Add the tag presets page to the settings menu of a course category.
 *
 * @param navigation_node $navigation Category settings node.
 * @param context_coursecat $context Category context.
 */
function qtype_mediatag_extend_navigation_category_settings(navigation_node $navigation, context_coursecat $context): void {
    if (!has_capability('qtype/mediatag:managepresets', $context)) {
        return;
    }
    $navigation->add(
        get_string('presets', 'qtype_mediatag'),
        new moodle_url('/question/type/mediatag/presets.php', ['contextid' => $context->id]),
        navigation_node::TYPE_SETTING,
        null,
        'qtype_mediatag_presets',
        new pix_icon('i/settings', '')
    );
}
