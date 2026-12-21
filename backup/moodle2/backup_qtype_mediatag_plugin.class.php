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
 * Backup of media annotation questions.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds options, tags, spans and files of media annotation questions to backups.
 *
 * Element names carry the plugin prefix because names must be unique within the question structure,
 * which already has a "tags" element for question tags.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_qtype_mediatag_plugin extends backup_qtype_plugin {
    /**
     * Data attached to the question element.
     *
     * @return backup_plugin_element
     */
    protected function define_question_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../qtype', 'mediatag');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $options = new backup_nested_element('mediatag', ['id'], [
            'mediatype', 'interactionmode', 'gradingmethod', 'mediaduration', 'maxplays', 'lockspeed', 'noseekahead',
            'showwaveform', 'showtranscript', 'maxmarkers', 'requirenotes', 'tiouthreshold', 'tiouscoring',
            'strictwindow', 'maxwindow', 'kofnrequired', 'tagpartial', 'fppenalty', 'autoweight', 'waveform',
            'correctfeedback', 'correctfeedbackformat', 'partiallycorrectfeedback', 'partiallycorrectfeedbackformat',
            'incorrectfeedback', 'incorrectfeedbackformat', 'shownumcorrect',
        ]);
        $tags = new backup_nested_element('qmtags');
        $tag = new backup_nested_element('qmtag', ['id'], ['tagno', 'label', 'colorhex', 'icon']);
        $spans = new backup_nested_element('qmspans');
        $span = new backup_nested_element('qmspan', ['id'], [
            'spanno', 'spantype', 'startsec', 'endsec', 'gracebuffer', 'tagno', 'weight', 'feedback',
        ]);

        $wrapper->add_child($options);
        $wrapper->add_child($tags);
        $tags->add_child($tag);
        $wrapper->add_child($spans);
        $spans->add_child($span);

        $parent = ['questionid' => backup::VAR_PARENTID];
        $options->set_source_table('qtype_mediatag_options', $parent);
        $tag->set_source_table('qtype_mediatag_tags', $parent, 'tagno ASC');
        $span->set_source_table('qtype_mediatag_spans', $parent, 'spanno ASC');

        return $plugin;
    }

    /**
     * File areas of the question type and the mapping of their item ids.
     *
     * Combined feedback and hint files belong to the question component and are handled by core.
     *
     * @return array<string, string>
     */
    public static function get_qtype_fileareas() {
        return ['media' => 'question_created', 'captions' => 'question_created'];
    }
}
