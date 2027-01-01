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
 * Manage the tag presets of the site or of a course category.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\form\preset_form;
use qtype_mediatag\local\plain_text;
use qtype_mediatag\local\preset_manager;

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
$systemcontext = context_system::instance();
$contextid = optional_param('contextid', $systemcontext->id, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

$context = context::instance_by_id($contextid, MUST_EXIST);
preset_manager::require_preset_context($context);
$baseurl = new moodle_url('/question/type/mediatag/presets.php', ['contextid' => $context->id]);
$title = get_string('presets', 'qtype_mediatag');

if ((int)$context->contextlevel === CONTEXT_SYSTEM) {
    admin_externalpage_setup('qtype_mediatag_presets', '', ['contextid' => $context->id], $baseurl);
} else {
    require_capability(preset_manager::CAPABILITY, $context);
    $PAGE->set_context($context);
    $PAGE->set_url($baseurl);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_category_by_id((int)$context->instanceid);
    $PAGE->set_title(get_string('presetsin', 'qtype_mediatag', $context->get_context_name(false)));
    $PAGE->set_heading($context->get_context_name(false));
    navigation_node::override_active_url($baseurl);
}
require_capability(preset_manager::CAPABILITY, $context);

$preset = null;
if ($id) {
    $preset = preset_manager::get($id);
    if ($preset->contextid !== (int)$context->id) {
        throw new moodle_exception('invalidrecord', 'error', $baseurl, 'qtype_mediatag_presets');
    }
}

if ($action === 'delete' && $preset) {
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        preset_manager::delete($preset->id);
        redirect(
            $baseurl,
            get_string('presetdeleted', 'qtype_mediatag', s(plain_text::format($preset->name))),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('presetdeleteconfirm', 'qtype_mediatag', s(plain_text::format($preset->name))),
        new moodle_url($baseurl, ['action' => 'delete', 'id' => $preset->id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    die();
}

if ($action === 'edit') {
    $formurl = new moodle_url($baseurl, ['action' => 'edit', 'id' => $id]);
    // As a text: the form drops the parameters of a moodle_url, and after a new login the page would open the list of the site.
    $form = new preset_form($formurl->out(false), ['tagcount' => $preset ? count($preset->tags) : 0]);
    if ($preset) {
        $form->set_preset($preset);
    } else {
        $form->set_data(['contextid' => $context->id, 'id' => 0]);
    }
    if ($form->is_cancelled()) {
        redirect($baseurl);
    }
    if ($data = $form->get_data()) {
        $tags = preset_manager::tags_from_form($data);
        if ($preset) {
            preset_manager::update($preset->id, $data->name, $tags);
        } else {
            preset_manager::create($context, $data->name, $tags);
        }
        redirect(
            $baseurl,
            get_string('presetsaved', 'qtype_mediatag', s(plain_text::format(plain_text::clean($data->name)))),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading($preset ? get_string('preseteditname', 'qtype_mediatag', s(plain_text::format($preset->name)))
        : get_string('presetadd', 'qtype_mediatag'));
    $form->display();
    echo $OUTPUT->footer();
    die();
}

$presets = preset_manager::list_for_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag(
    'p',
    get_string('presetsintro', 'qtype_mediatag', preset_manager::context_name($context)),
    ['class' => 'qmtag-presetsintro text-body-secondary']
);
echo html_writer::div(
    $OUTPUT->single_button(
        new moodle_url($baseurl, ['action' => 'edit']),
        get_string('presetadd', 'qtype_mediatag'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    ),
    'mb-3'
);

if (!$presets) {
    echo $OUTPUT->notification(get_string('presetsnone', 'qtype_mediatag'), \core\output\notification::NOTIFY_INFO, false);
} else {
    $table = new html_table();
    $table->head = [
        get_string('presetname', 'qtype_mediatag'),
        get_string('presettags', 'qtype_mediatag'),
        get_string('lastmodified'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'generaltable qmtag-presets';
    foreach ($presets as $item) {
        $badges = [];
        foreach ($item->tags as $tag) {
            $badges[] = html_writer::span(s($tag->label), 'badge rounded-pill me-1 mb-1', [
                'style' => 'background-color: ' . $tag->colorhex . '; color: ' .
                    \qtype_mediatag\local\palette::text_colour($tag->colorhex) . ';',
                'data-qmtag-icon' => $tag->icon,
            ]);
        }
        $actions = $OUTPUT->action_icon(
            new moodle_url($baseurl, ['action' => 'edit', 'id' => $item->id]),
            new pix_icon('t/edit', get_string('edit'))
        ) . $OUTPUT->action_icon(
            new moodle_url($baseurl, ['action' => 'delete', 'id' => $item->id]),
            new pix_icon('t/delete', get_string('delete'))
        );
        $table->data[] = [
            s(plain_text::format($item->name, ['context' => $context])),
            implode('', $badges),
            userdate((int)$item->timemodified, get_string('strftimedatetimeshort', 'core_langconfig')),
            $actions,
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
