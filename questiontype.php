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
 * Question type class for the media timestamp annotation question type.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\grading\config;
use qtype_mediatag\grading\span;
use qtype_mediatag\local\options_helper;
use qtype_mediatag\local\palette;
use qtype_mediatag\local\plain_text;
use qtype_mediatag\local\preset_manager;
use qtype_mediatag\local\timeutil;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/repository/lib.php');
require_once($CFG->dirroot . '/question/type/mediatag/question.php');

/**
 * The media timestamp annotation question type.
 *
 * Teachers attach an audio or video file and mark target events on its timeline; students
 * mark the same events while they listen or watch.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_mediatag extends question_type {
    /** @var string[] Option fields copied verbatim between form, database, backup and XML. */
    public const OPTION_FIELDS = [
        'mediatype', 'interactionmode', 'gradingmethod', 'mediaduration', 'maxplays', 'lockspeed', 'noseekahead',
        'showwaveform', 'showtranscript', 'maxmarkers', 'requirenotes', 'tiouthreshold', 'tiouscoring',
        'strictwindow', 'maxwindow', 'kofnrequired', 'tagpartial', 'fppenalty', 'autoweight', 'waveform',
    ];

    /** @var string[] Accepted media file types. */
    public const MEDIA_TYPES = ['.mp3', '.wav', '.ogg', '.oga', '.m4a', '.mp4', '.m4v', '.webm', '.ogv'];

    #[\Override]
    public function is_manual_graded() {
        // Only hybrid questions are, but quiz reports must expect manual grading for this type.
        return true;
    }

    #[\Override]
    public function is_question_manual_graded($question, $otherquestionsinuse) {
        return isset($question->options->gradingmethod) && $question->options->gradingmethod === config::METHOD_HYBRID;
    }

    #[\Override]
    public function can_analyse_responses() {
        return true;
    }

    /**
     * File picker options for the media file.
     *
     * @return array
     */
    public static function media_file_options(): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'accepted_types' => self::MEDIA_TYPES,
            'return_types' => FILE_INTERNAL,
        ];
    }

    /**
     * File picker options for the WebVTT captions file.
     *
     * @return array
     */
    public static function captions_file_options(): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'accepted_types' => ['.vtt'],
            'return_types' => FILE_INTERNAL,
        ];
    }

    #[\Override]
    public function get_question_options($question) {
        global $DB;
        $question->options = $DB->get_record('qtype_mediatag_options', ['questionid' => $question->id]);
        if (!$question->options) {
            // Data from an incomplete earlier build or a failed import: keep the question usable.
            $question->options = (object)options_helper::defaults();
            $question->options->missing = true;
        }
        $question->options->tags = $DB->get_records('qtype_mediatag_tags', ['questionid' => $question->id], 'tagno ASC');
        $question->options->spans = $DB->get_records('qtype_mediatag_spans', ['questionid' => $question->id], 'spanno ASC');
        parent::get_question_options($question);
        // This type does not use question_answers; drop the empty list so the data matches backups.
        unset($question->options->answers);
        return true;
    }

    #[\Override]
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        // Percent fields arrive as percentages; remember them as the stored fractions.
        $values = options_helper::from_form($fromform);
        foreach (['interactionmode', 'gradingmethod', 'tiouthreshold', 'tagpartial', 'fppenalty', 'maxmarkers'] as $field) {
            if (isset($values[$field])) {
                $this->set_default_value($field, (string)$values[$field]);
            }
        }
    }

    #[\Override]
    public function save_question_options($question) {
        global $DB;
        $context = $question->context;

        if (isset($question->media)) {
            file_save_draft_area_files(
                $question->media,
                $context->id,
                'qtype_mediatag',
                'media',
                $question->id,
                self::media_file_options()
            );
        }
        if (isset($question->captions)) {
            file_save_draft_area_files(
                $question->captions,
                $context->id,
                'qtype_mediatag',
                'captions',
                $question->id,
                self::captions_file_options()
            );
        }

        $options = $DB->get_record('qtype_mediatag_options', ['questionid' => $question->id]);
        if (!$options) {
            $options = (object)['questionid' => $question->id];
            $options->id = $DB->insert_record('qtype_mediatag_options', (object)array_merge(
                options_helper::defaults(),
                ['questionid' => $question->id]
            ));
        }
        $values = options_helper::clean(options_helper::from_form($question));
        foreach ($values as $field => $value) {
            $options->$field = $value;
        }
        $options->mediatype = $this->detect_media_type($context->id, (int)$question->id, $options->mediatype);
        $options = $this->save_combined_feedback_helper($options, $question, $context, true);
        $DB->update_record('qtype_mediatag_options', $options);

        $tagmap = $this->save_tags($question);
        $this->save_spans($question, $tagmap, $options);
        $this->save_tag_preset($question);
        $this->save_hints($question, true);
        return true;
    }

    /**
     * Save the tags from the form, numbering them without gaps.
     *
     * @param stdClass $question Form data.
     * @return array<int, int> Map from the 1-based form row to the saved tag number.
     */
    protected function save_tags(stdClass $question): array {
        global $DB;
        $DB->delete_records('qtype_mediatag_tags', ['questionid' => $question->id]);
        $map = [];
        if (!config::mode_uses_tags($question->interactionmode ?? config::MODE_RANGE_TAG)) {
            return $map;
        }
        $records = [];
        $tagno = 0;
        foreach ($question->taglabel ?? [] as $row => $label) {
            // Imported questions do not pass the cleaning of the form.
            $label = trim(plain_text::clean((string)$label));
            if ($label === '' || $tagno >= palette::MAXTAGS) {
                continue;
            }
            $tagno++;
            $map[(int)$row + 1] = $tagno;
            $records[] = (object)[
                'questionid' => $question->id,
                'tagno' => $tagno,
                'label' => core_text::substr($label, 0, 255),
                'colorhex' => palette::clean_colour((string)($question->tagcolour[$row] ?? ''), $tagno),
                'icon' => palette::clean_icon((string)($question->tagicon[$row] ?? ''), $tagno),
            ];
        }
        if ($records) {
            $DB->insert_records('qtype_mediatag_tags', $records);
        }
        return $map;
    }

    /**
     * Store the tags of the form as a new preset when the teacher asked for it.
     *
     * Only contexts offered for the question's own context are accepted, and the teacher needs
     * the preset capability there.
     *
     * @param stdClass $question Form data.
     */
    protected function save_tag_preset(stdClass $question): void {
        $name = trim((string)($question->savepresetname ?? ''));
        $contextid = (int)($question->savepresetcontext ?? 0);
        if ($name === '' || !$contextid || empty($question->context)) {
            return;
        }
        $context = null;
        foreach (preset_manager::contexts_for($question->context) as $candidate) {
            if ((int)$candidate->id === $contextid) {
                $context = $candidate;
            }
        }
        if (!$context) {
            throw new coding_exception('Tag presets can only be saved for the site or a category above the question.');
        }
        require_capability(preset_manager::CAPABILITY, $context);
        $tags = preset_manager::tags_from_form($question);
        if ($tags) {
            preset_manager::create($context, $name, $tags);
        }
    }

    /**
     * Save the targets and distractors from the form.
     *
     * @param stdClass $question Form data.
     * @param array $tagmap Map from tag form row to tag number.
     * @param stdClass $options Saved options.
     */
    protected function save_spans(stdClass $question, array $tagmap, stdClass $options): void {
        global $DB;
        $DB->delete_records('qtype_mediatag_spans', ['questionid' => $question->id]);
        $point = $options->interactionmode === config::MODE_POINT;
        $records = [];
        foreach (array_keys($question->spanstart ?? []) as $row) {
            $record = $this->span_record($question, $row, $point, $tagmap);
            if ($record !== null) {
                $record->spanno = count($records) + 1;
                $records[] = $record;
            }
        }
        if ($records) {
            $DB->insert_records('qtype_mediatag_spans', $records);
        }
    }

    /**
     * Build the database record of one span row of the form.
     *
     * @param stdClass $question Form data.
     * @param int|string $row Row key.
     * @param bool $point Whether the question uses point events.
     * @param array $tagmap Map from tag form row to tag number.
     * @return stdClass|null Record without spanno, or null for an empty row.
     */
    protected function span_record(stdClass $question, $row, bool $point, array $tagmap): ?stdClass {
        $start = timeutil::parse((string)$question->spanstart[$row]);
        if ($start === null) {
            return null;
        }
        $endvalue = (string)($question->spanend[$row] ?? '');
        $end = ($point && trim($endvalue) === '') ? $start : (timeutil::parse($endvalue) ?? $start);
        $type = ($question->spantype[$row] ?? span::TYPE_TARGET) === span::TYPE_DISTRACTOR
            ? span::TYPE_DISTRACTOR : span::TYPE_TARGET;
        $weight = $type === span::TYPE_TARGET
            ? max(0.001, options_helper::bounded($question->spanweight[$row] ?? 1, options_helper::MAXVALUE)) : 0;
        return (object)[
            'questionid' => $question->id,
            'spantype' => $type,
            'startsec' => options_helper::bounded(min($start, $end), options_helper::MAXSECONDS),
            'endsec' => options_helper::bounded(max($start, $end), options_helper::MAXSECONDS),
            'gracebuffer' => options_helper::bounded($question->spangrace[$row] ?? 0, options_helper::MAXVALUE),
            'tagno' => $tagmap[(int)($question->spantag[$row] ?? 0)] ?? 0,
            'weight' => $weight,
            'feedback' => plain_text::clean(trim((string)($question->spanfeedback[$row] ?? ''))),
        ];
    }

    /**
     * Work out whether the stored media file is audio or video.
     *
     * @param int $contextid Question context id.
     * @param int $questionid Question id.
     * @param string $fallback Value to keep when no file is stored.
     * @return string 'audio' or 'video'.
     */
    protected function detect_media_type(int $contextid, int $questionid, string $fallback): string {
        $fs = get_file_storage();
        foreach ($fs->get_area_files($contextid, 'qtype_mediatag', 'media', $questionid, 'id', false) as $file) {
            return str_starts_with((string)$file->get_mimetype(), 'video/') ? 'video' : 'audio';
        }
        return $fallback === 'video' ? 'video' : 'audio';
    }

    #[\Override]
    protected function make_hint($hint) {
        return question_hint_with_parts::load_from_record($hint);
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $options = $questiondata->options;
        $question->mediatype = ($options->mediatype ?? 'audio') === 'video' ? 'video' : 'audio';
        $question->interactionmode = (string)($options->interactionmode ?? config::MODE_RANGE_TAG);
        $question->gradingmethod = (string)($options->gradingmethod ?? config::METHOD_TIOU);
        $question->waveform = $options->waveform ?? null;
        $question->mediaduration = (float)($options->mediaduration ?? 0);
        $question->maxplays = (int)($options->maxplays ?? 0);
        $question->lockspeed = (bool)($options->lockspeed ?? false);
        $question->noseekahead = (bool)($options->noseekahead ?? false);
        $question->showwaveform = (bool)($options->showwaveform ?? true);
        $question->showtranscript = (bool)($options->showtranscript ?? true);
        $question->maxmarkers = max(1, (int)($options->maxmarkers ?? 20));
        $question->requirenotes = (bool)($options->requirenotes ?? false);
        $question->autoweight = (float)($options->autoweight ?? 0.7);
        $question->shownumcorrect = (bool)($options->shownumcorrect ?? false);
        $question->optionsmissing = !empty($options->missing);

        $question->tags = [];
        foreach ($options->tags ?? [] as $tag) {
            $tagno = (int)$tag->tagno;
            $question->tags[$tagno] = (object)[
                'no' => $tagno,
                'label' => (string)$tag->label,
                'colour' => palette::clean_colour((string)$tag->colorhex, $tagno),
                'icon' => palette::clean_icon((string)$tag->icon, $tagno),
            ];
        }

        $question->targets = [];
        $question->distractors = [];
        foreach ($options->spans ?? [] as $record) {
            $span = new span(
                (int)$record->spanno,
                (string)$record->spantype,
                (float)$record->startsec,
                (float)$record->endsec,
                (float)$record->gracebuffer,
                (int)$record->tagno,
                (float)$record->weight,
                (string)($record->feedback ?? ''),
            );
            if ($span->is_target()) {
                $question->targets[$span->no] = $span;
            } else {
                $question->distractors[$span->no] = $span;
            }
        }

        $question->config = new config(
            (string)($options->interactionmode ?? config::MODE_RANGE_TAG),
            (string)($options->gradingmethod ?? config::METHOD_TIOU),
            (float)($options->tiouthreshold ?? 0.5),
            (string)($options->tiouscoring ?? config::SCORING_PROPORTIONAL),
            (float)($options->strictwindow ?? 1),
            (float)($options->maxwindow ?? 3),
            (int)($options->kofnrequired ?? 0),
            (float)($options->tagpartial ?? 0.5),
            (float)($options->fppenalty ?? 0.25),
            config::mode_uses_tags((string)($options->interactionmode ?? '')) && !empty($question->tags),
        );

        if (!$question->optionsmissing) {
            $this->initialise_combined_feedback($question, $questiondata, true);
        }
    }

    #[\Override]
    public function delete_question($questionid, $contextid) {
        global $DB;
        $DB->delete_records('qtype_mediatag_spans', ['questionid' => $questionid]);
        $DB->delete_records('qtype_mediatag_tags', ['questionid' => $questionid]);
        $DB->delete_records('qtype_mediatag_options', ['questionid' => $questionid]);
        parent::delete_question($questionid, $contextid);
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $fs = get_file_storage();
        $fs->move_area_files_to_new_context($oldcontextid, $newcontextid, 'qtype_mediatag', 'media', $questionid);
        $fs->move_area_files_to_new_context($oldcontextid, $newcontextid, 'qtype_mediatag', 'captions', $questionid);
        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        $fs = get_file_storage();
        $fs->delete_area_files($contextid, 'qtype_mediatag', 'media', $questionid);
        $fs->delete_area_files($contextid, 'qtype_mediatag', 'captions', $questionid);
        $this->delete_files_in_combined_feedback($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    #[\Override]
    public function get_possible_responses($questiondata) {
        $question = $this->make_question($questiondata);
        $responses = [];
        foreach ($question->targets as $target) {
            $label = get_string('targetlabel', 'qtype_mediatag', (object)[
                'no' => $target->no,
                'start' => timeutil::format($target->start),
                'end' => timeutil::format($target->end),
            ]);
            $classes = [
                'identified' => new question_possible_response(
                    get_string('classidentified', 'qtype_mediatag', $label),
                    1
                ),
            ];
            if ($question->config->usetags && $target->tag) {
                $classes['wrongtag'] = new question_possible_response(
                    get_string('classwrongtag', 'qtype_mediatag', $label),
                    $question->config->tagpartial
                );
            }
            $classes['missed'] = new question_possible_response(get_string('classmissed', 'qtype_mediatag', $label), 0);
            $classes[null] = question_possible_response::no_response();
            $responses[$target->no] = $classes;
        }
        return $responses;
    }

    #[\Override]
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (!isset($data['@']['type']) || $data['@']['type'] !== 'mediatag') {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = 'mediatag';

        $defaults = options_helper::defaults();
        foreach (self::OPTION_FIELDS as $field) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#'], $defaults[$field] ?? '');
        }

        $question->media = $format->import_files_as_draft($format->getpath($data, ['#', 'media', 0, '#', 'file'], []));
        $question->captions = $format->import_files_as_draft($format->getpath($data, ['#', 'captions', 0, '#', 'file'], []));

        $question->taglabel = [];
        $question->tagcolour = [];
        $question->tagicon = [];
        foreach ($format->getpath($data, ['#', 'tag'], []) as $tagxml) {
            $question->taglabel[] = $format->getpath($tagxml, ['#', 'label', 0, '#'], '', true);
            $question->tagcolour[] = $format->getpath($tagxml, ['#', 'colorhex', 0, '#'], '');
            $question->tagicon[] = $format->getpath($tagxml, ['#', 'icon', 0, '#'], '');
        }

        foreach ($format->getpath($data, ['#', 'span'], []) as $i => $spanxml) {
            $question->spantype[$i] = $format->getpath($spanxml, ['#', 'spantype', 0, '#'], span::TYPE_TARGET);
            $question->spanstart[$i] = $format->getpath($spanxml, ['#', 'startsec', 0, '#'], '');
            $question->spanend[$i] = $format->getpath($spanxml, ['#', 'endsec', 0, '#'], '');
            $question->spangrace[$i] = $format->getpath($spanxml, ['#', 'gracebuffer', 0, '#'], 0);
            // Tag numbers equal tag rows here because exported tags are numbered without gaps.
            $question->spantag[$i] = $format->getpath($spanxml, ['#', 'tagno', 0, '#'], 0);
            $question->spanweight[$i] = $format->getpath($spanxml, ['#', 'weight', 0, '#'], 1);
            $question->spanfeedback[$i] = $format->getpath($spanxml, ['#', 'feedback', 0, '#'], '', true);
        }

        $format->import_combined_feedback($question, $data, true);
        $format->import_hints($question, $data, true, false, $format->get_format($question->questiontextformat));
        return $question;
    }

    #[\Override]
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $fs = get_file_storage();
        $contextid = $question->contextid;
        $options = $question->options;
        $output = '';
        foreach (self::OPTION_FIELDS as $field) {
            $value = $options->$field ?? '';
            $output .= "    <{$field}>" . $format->xml_escape((string)$value) . "</{$field}>\n";
        }

        $files = $fs->get_area_files($contextid, 'qtype_mediatag', 'media', $question->id);
        $output .= "    <media>" . $format->write_files($files) . "</media>\n";
        $files = $fs->get_area_files($contextid, 'qtype_mediatag', 'captions', $question->id);
        $output .= "    <captions>" . $format->write_files($files) . "</captions>\n";

        foreach ($options->tags ?? [] as $tag) {
            $output .= "    <tag>\n";
            $output .= "      <label>" . $format->xml_escape($tag->label) . "</label>\n";
            $output .= "      <colorhex>" . $format->xml_escape($tag->colorhex) . "</colorhex>\n";
            $output .= "      <icon>" . $format->xml_escape($tag->icon) . "</icon>\n";
            $output .= "    </tag>\n";
        }
        foreach ($options->spans ?? [] as $span) {
            $output .= "    <span>\n";
            foreach (['spantype', 'startsec', 'endsec', 'gracebuffer', 'tagno', 'weight', 'feedback'] as $field) {
                $output .= "      <{$field}>" . $format->xml_escape((string)($span->$field ?? '')) . "</{$field}>\n";
            }
            $output .= "    </span>\n";
        }

        $output .= $format->write_combined_feedback($options, $question->id, $contextid);
        return $output;
    }
}
