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
 * Restore of media annotation questions.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\grading\span;
use qtype_mediatag\local\options_helper;
use qtype_mediatag\local\palette;
use qtype_mediatag\local\plain_text;

/**
 * Restores options, tags and spans of media annotation questions.
 *
 * Responses refer to tags by number, so student attempts need no recoding. Values are bounded
 * like submitted form data because backup files can be edited outside Moodle.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_mediatag_plugin extends restore_qtype_plugin {
    /**
     * Paths handled at question level.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [
            new restore_path_element('mediatag', $this->get_pathfor('/mediatag')),
            new restore_path_element('qmtag', $this->get_pathfor('/qmtags/qmtag')),
            new restore_path_element('qmspan', $this->get_pathfor('/qmspans/qmspan')),
        ];
    }

    /**
     * Restore the options of a question.
     *
     * @param array $data Backup data.
     */
    public function process_mediatag($data) {
        $questionid = $this->created_question_id();
        if (!$questionid) {
            return;
        }
        // Fields the backup lacks or holds as null get their defaults.
        $given = array_filter((array)$data, fn($value) => $value !== null);
        $record = (object)options_helper::clean($given);
        foreach (['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'] as $field) {
            $record->$field = (string)($given[$field] ?? '');
            $record->{$field . 'format'} = (int)($given[$field . 'format'] ?? FORMAT_HTML);
        }
        $record->shownumcorrect = empty($given['shownumcorrect']) ? 0 : 1;
        $record->questionid = $questionid;
        $this->insert_once('qtype_mediatag_options', $record, ['questionid'], (int)$data['id']);
    }

    /**
     * Restore one tag.
     *
     * @param array $data Backup data.
     */
    public function process_qmtag($data) {
        $questionid = $this->created_question_id();
        $tagno = (int)$data['tagno'];
        if (!$questionid || $tagno < 1 || $tagno > palette::MAXTAGS) {
            return;
        }
        $this->insert_once('qtype_mediatag_tags', (object)[
            'questionid' => $questionid,
            'tagno' => $tagno,
            'label' => core_text::substr(clean_param((string)($data['label'] ?? ''), PARAM_TEXT), 0, 255),
            'colorhex' => palette::clean_colour((string)($data['colorhex'] ?? ''), $tagno),
            'icon' => palette::clean_icon((string)($data['icon'] ?? ''), $tagno),
        ], ['questionid', 'tagno'], (int)$data['id']);
    }

    /**
     * Restore one target or distractor.
     *
     * @param array $data Backup data.
     */
    public function process_qmspan($data) {
        $questionid = $this->created_question_id();
        $spanno = (int)$data['spanno'];
        if (!$questionid || $spanno < 1) {
            return;
        }
        $type = ($data['spantype'] ?? '') === span::TYPE_DISTRACTOR ? span::TYPE_DISTRACTOR : span::TYPE_TARGET;
        $start = $this->seconds($data['startsec'] ?? 0);
        $end = $this->seconds($data['endsec'] ?? $start);
        $this->insert_once('qtype_mediatag_spans', (object)[
            'questionid' => $questionid,
            'spanno' => $spanno,
            'spantype' => $type,
            'startsec' => min($start, $end),
            'endsec' => max($start, $end),
            'gracebuffer' => $this->seconds($data['gracebuffer'] ?? 0),
            'tagno' => min(palette::MAXTAGS, max(0, (int)($data['tagno'] ?? 0))),
            'weight' => $type === span::TYPE_TARGET ? max(0.001, $this->seconds($data['weight'] ?? 1)) : 0,
            'feedback' => plain_text::clean((string)($data['feedback'] ?? '')),
        ], ['questionid', 'spanno'], (int)$data['id']);
    }

    /**
     * New id of the current question when this restore created it.
     *
     * @return int 0 when an existing question is reused, so its data must stay as it is.
     */
    private function created_question_id(): int {
        $created = $this->get_mappingid('question_created', $this->get_old_parentid('question'));
        return $created ? (int)$this->get_new_parentid('question') : 0;
    }

    /**
     * Read a non-negative number with three decimals.
     *
     * @param mixed $value Backup value.
     * @return float
     */
    private function seconds($value): float {
        return round(max(0.0, options_helper::number($value)), 3);
    }

    /**
     * Insert a record unless its unique key is taken, and map its id for the link decoder.
     *
     * @param string $table Table name, also the mapping name.
     * @param stdClass $record Record.
     * @param string[] $key Fields of the unique key.
     * @param int $oldid Id in the backup.
     */
    private function insert_once(string $table, stdClass $record, array $key, int $oldid): void {
        global $DB;
        if ($DB->record_exists($table, array_intersect_key((array)$record, array_flip($key)))) {
            return;
        }
        $this->set_mapping($table, $oldid, $DB->insert_record($table, $record));
    }

    /**
     * Texts whose links to the original course are rewritten.
     *
     * Links are encoded in every text of a backup, so plain-text fields are listed too.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        $feedback = ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'];
        return [
            new restore_decode_content('qtype_mediatag_options', $feedback, 'qtype_mediatag_options'),
            new restore_decode_content('qtype_mediatag_tags', ['label'], 'qtype_mediatag_tags'),
            new restore_decode_content('qtype_mediatag_spans', ['feedback'], 'qtype_mediatag_spans'),
        ];
    }

    /**
     * Question data in the shape of {@see qtype_mediatag::get_question_options()}, used to find
     * out whether the site already has the question.
     *
     * Early 4.5 releases have no parent method, hence no Override attribute here.
     *
     * @param array $backupdata Tags of the question element.
     * @return stdClass
     */
    public static function convert_backup_to_questiondata(array $backupdata): stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        $plugindata = $backupdata['plugin_qtype_mediatag_question'] ?? [];
        if (empty($plugindata['mediatag'])) {
            // The question had no options record; it is loaded with defaults in that case.
            $questiondata->options = (object)options_helper::defaults();
            $questiondata->options->missing = true;
        }
        $questiondata->options->tags = array_map(fn($tag) => (object)$tag, $plugindata['qmtags']['qmtag'] ?? []);
        $questiondata->options->spans = array_map(fn($span) => (object)$span, $plugindata['qmspans']['qmspan'] ?? []);
        return $questiondata;
    }

    /**
     * Fields that differ between a backup and the same question on the site.
     *
     * @return string[]
     */
    protected function define_excluded_identity_hash_fields(): array {
        return [
            '/options/tags/id',
            '/options/tags/questionid',
            '/options/spans/id',
            '/options/spans/questionid',
        ];
    }
}
