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

declare(strict_types=1);

namespace qtype_mediatag\form;

use qtype_mediatag\local\palette;
use qtype_mediatag\local\plain_text;
use qtype_mediatag\local\preset_manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form to create or change a tag preset.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_form extends \moodleform {
    /** @var int Tag rows shown on a new preset. */
    protected const TAG_ROWS = 4;

    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $existing = (int)($this->_customdata['tagcount'] ?? 0);

        $mform->addElement('hidden', 'contextid');
        $mform->setType('contextid', PARAM_INT);
        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'action', 'edit');
        $mform->setType('action', PARAM_ALPHA);

        $mform->addElement('text', 'name', get_string('presetname', 'qtype_mediatag'), ['size' => 40]);
        $mform->setType('name', PARAM_RAW_TRIMMED);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule(
            'name',
            get_string('maximumchars', '', preset_manager::MAXNAMELENGTH),
            'maxlength',
            preset_manager::MAXNAMELENGTH,
            'client'
        );
        $mform->addHelpButton('name', 'presetname', 'qtype_mediatag');

        $mform->addElement('static', 'presettagsintro', '', get_string('presettagsintro', 'qtype_mediatag'));

        $rows = min(palette::MAXTAGS, max(self::TAG_ROWS, $existing + 1));
        $group = [
            $mform->createElement('text', 'taglabel', get_string('taglabel', 'qtype_mediatag'), ['size' => 24]),
            $mform->createElement('select', 'tagcolour', get_string('tagcolour', 'qtype_mediatag'), palette::colour_options()),
            $mform->createElement('select', 'tagicon', get_string('tagicon', 'qtype_mediatag'), palette::icon_options()),
        ];
        $repeated = [$mform->createElement('group', 'tagrow', get_string('tagno', 'qtype_mediatag', '{no}'), $group, ' ', false)];
        $options = [
            'taglabel' => ['type' => PARAM_RAW_TRIMMED],
            'tagcolour' => ['type' => PARAM_TEXT],
            'tagicon' => ['type' => PARAM_ALPHA],
        ];
        $count = $this->repeat_elements(
            $repeated,
            $rows,
            $options,
            'notags',
            'addtags',
            2,
            get_string('addmoretags', 'qtype_mediatag'),
            true
        );
        for ($i = 0; $i < $count; $i++) {
            $mform->setDefault("tagcolour[$i]", palette::default_colour($i + 1));
            $mform->setDefault("tagicon[$i]", palette::default_icon($i + 1));
        }

        $this->add_action_buttons();
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (trim(plain_text::clean((string)($data['name'] ?? ''))) === '') {
            $errors['name'] = get_string('required');
        }
        $seen = [];
        $first = null;
        foreach ($data['taglabel'] ?? [] as $i => $label) {
            $label = trim(plain_text::clean((string)$label));
            if ($label === '') {
                continue;
            }
            $first ??= $i;
            $key = \core_text::strtolower($label);
            if (isset($seen[$key])) {
                $errors["tagrow[$i]"] = get_string('errorduplicatetag', 'qtype_mediatag', s($label));
            }
            $seen[$key] = true;
        }
        if (!$seen) {
            $errors['tagrow[0]'] = get_string('errorpresetnotags', 'qtype_mediatag');
        } else if (count($seen) > palette::MAXTAGS) {
            $errors["tagrow[$first]"] = get_string('errortoomanytags', 'qtype_mediatag', palette::MAXTAGS);
        }
        return $errors;
    }

    /**
     * Load a preset into the form.
     *
     * @param \stdClass $preset Preset from {@see preset_manager::get()}.
     */
    public function set_preset(\stdClass $preset): void {
        $data = (object)['id' => $preset->id, 'contextid' => $preset->contextid, 'name' => $preset->name];
        foreach (array_values($preset->tags) as $i => $tag) {
            $data->taglabel[$i] = $tag->label;
            $data->tagcolour[$i] = $tag->colorhex;
            $data->tagicon[$i] = $tag->icon;
            // The defaults of these fields are kept under their full names and win over the lists.
            $data->{"tagcolour[$i]"} = $tag->colorhex;
            $data->{"tagicon[$i]"} = $tag->icon;
        }
        $this->set_data($data);
    }
}
