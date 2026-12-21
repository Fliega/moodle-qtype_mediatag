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
 * Test helper for the media timestamp annotation question type.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\local\options_helper;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/mediatag/questiontype.php');

/**
 * Test questions for the media timestamp annotation question type.
 *
 * Four questions, one per interaction mode, with the same data as the XML fixture:
 * - range: range and tag, t-IoU, two targets and a distractor, two hints;
 * - point: point events, proximity, one target;
 * - notags: ranges without tags, K of N (2 of 3), full t-IoU scoring;
 * - critique: range, tag and critique, hybrid grading, notes required.
 *
 * Saved questions get fixtures/tones.wav, a 60 second recording with tones at the events.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_mediatag_test_helper extends question_test_helper {
    #[\Override]
    public function get_test_questions() {
        return ['range', 'point', 'notags', 'critique'];
    }

    /**
     * Definition shared by the in-memory, database and form versions of a test question.
     *
     * Spans are lists of type, start, end, grace, tag number, weight and feedback.
     *
     * @param string $which Test question name.
     * @return array{name: string, options: array, tags: array[], spans: array[], hints: array[]}
     */
    protected static function definition(string $which): array {
        $tags = [['Hesitation', '#0072B2', 'circle'], ['Stress & tone', '#E69F00', 'square']];
        return match ($which) {
            'range' => [
                'name' => 'Range and tag',
                'options' => ['interactionmode' => 'range_tag', 'gradingmethod' => 't_iou', 'mediaduration' => 60,
                    'maxplays' => 3, 'lockspeed' => 1, 'noseekahead' => 1, 'tiouthreshold' => 0.65],
                'tags' => $tags,
                'spans' => [
                    ['target', 14.2, 19.8, 1.5, 1, 1, 'Pause before the answer'],
                    ['target', 30, 32.5, 0.5, 2, 2.5, 'Wrong stress'],
                    ['distractor', 40, 42, 0, 0, 0, 'A normal breath'],
                ],
                'hints' => [
                    ['Listen to the pauses.', 1, 0],
                    ['There are two events.', 0, 1],
                ],
            ],
            'point' => [
                'name' => 'Point events',
                'options' => ['interactionmode' => 'point_spot', 'gradingmethod' => 'proximity', 'mediaduration' => 60,
                    'strictwindow' => 0.75, 'maxwindow' => 2.25],
                'tags' => $tags,
                'spans' => [['target', 5.25, 5.25, 0.25, 1, 1, 'Whistle']],
                'hints' => [],
            ],
            'notags' => [
                'name' => 'Ranges without tags',
                'options' => ['interactionmode' => 'range_notags', 'gradingmethod' => 'k_of_n', 'mediaduration' => 60,
                    'tiouscoring' => 'full', 'kofnrequired' => 2],
                'tags' => [],
                'spans' => [
                    ['target', 3, 6, 1, 0, 1, ''],
                    ['target', 13, 16, 1, 0, 1, ''],
                    ['target', 23, 26, 1, 0, 1, ''],
                ],
                'hints' => [],
            ],
            'critique' => [
                'name' => 'Critique',
                'options' => ['interactionmode' => 'range_critique', 'gradingmethod' => 'hybrid', 'mediaduration' => 60,
                    'maxmarkers' => 5, 'requirenotes' => 1, 'autoweight' => 0.6],
                'tags' => $tags,
                'spans' => [['target', 8, 12, 1, 2, 1, 'Open question']],
                'hints' => [],
            ],
            default => throw new coding_exception('Unknown test question ' . $which),
        };
    }

    /**
     * Question data as {@see question_bank::load_question_data()} returns it.
     *
     * @param string $which Test question name.
     * @return stdClass
     */
    protected static function question_data(string $which): stdClass {
        $definition = self::definition($which);
        $qdata = new stdClass();
        test_question_maker::initialise_question_data($qdata);
        $qdata->qtype = 'mediatag';
        $qdata->name = $definition['name'];
        $qdata->questiontext = '<p>' . $definition['name'] . ': mark the events.</p>';
        $qdata->generalfeedback = '';
        $qdata->defaultmark = 2;

        $qdata->options = (object)array_merge(
            options_helper::defaults(),
            options_helper::clean($definition['options']),
            [
                'correctfeedback' => '<p>Well heard.</p>',
                'partiallycorrectfeedback' => '<p>Partly right.</p>',
                'incorrectfeedback' => '<p>Listen again.</p>',
                'shownumcorrect' => 1,
            ]
        );
        $qdata->options->tags = [];
        foreach ($definition['tags'] as $i => [$label, $colour, $icon]) {
            $qdata->options->tags[$i + 1] = (object)['id' => $i + 1, 'questionid' => 0, 'tagno' => $i + 1,
                'label' => $label, 'colorhex' => $colour, 'icon' => $icon];
        }
        $qdata->options->spans = [];
        foreach ($definition['spans'] as $i => [$type, $start, $end, $grace, $tag, $weight, $feedback]) {
            $qdata->options->spans[$i + 1] = (object)['id' => $i + 1, 'questionid' => 0, 'spanno' => $i + 1,
                'spantype' => $type, 'startsec' => $start, 'endsec' => $end, 'gracebuffer' => $grace, 'tagno' => $tag,
                'weight' => $weight, 'feedback' => $feedback];
        }
        foreach ($definition['hints'] as $i => [$text, $shownumcorrect, $clearwrong]) {
            $qdata->hints[$i + 1] = (object)['id' => $i + 1, 'questionid' => 0, 'hint' => $text, 'hintformat' => FORMAT_HTML,
                'shownumcorrect' => $shownumcorrect, 'clearwrong' => $clearwrong, 'options' => null];
        }
        $qdata->options->hints = $qdata->hints;
        return $qdata;
    }

    /**
     * Form data as the editing form submits it.
     *
     * @param string $which Test question name.
     * @return stdClass
     */
    protected static function form_data(string $which): stdClass {
        $definition = self::definition($which);
        $options = options_helper::clean($definition['options']);
        $form = (object)[
            'name' => $definition['name'],
            'questiontext' => ['text' => '<p>' . $definition['name'] . ': mark the events.</p>', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => '', 'format' => FORMAT_HTML],
            'defaultmark' => 2,
            'penalty' => 0.3333333,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'correctfeedback' => ['text' => '<p>Well heard.</p>', 'format' => FORMAT_HTML],
            'partiallycorrectfeedback' => ['text' => '<p>Partly right.</p>', 'format' => FORMAT_HTML],
            'incorrectfeedback' => ['text' => '<p>Listen again.</p>', 'format' => FORMAT_HTML],
            'shownumcorrect' => 1,
        ];
        foreach ($options as $field => $value) {
            if (in_array($field, ['tiouthreshold', 'tagpartial', 'fppenalty', 'autoweight'], true)) {
                $form->{$field . 'percent'} = (string)round($value * 100, 1);
            } else if ($field !== 'waveform') {
                $form->$field = $value;
            }
        }
        foreach (['taglabel', 'tagcolour', 'tagicon'] as $i => $field) {
            $form->$field = array_column($definition['tags'], $i);
        }
        $fields = ['spantype', 'spanstart', 'spanend', 'spangrace', 'spantag', 'spanweight', 'spanfeedback'];
        foreach ($fields as $i => $field) {
            $form->$field = array_map('strval', array_column($definition['spans'], $i));
        }
        $form->media = self::media_draft();
        $form->hint = [];
        $form->hintshownumcorrect = [];
        $form->hintclearwrong = [];
        foreach ($definition['hints'] as $i => [$text, $shownumcorrect, $clearwrong]) {
            $form->hint[$i] = ['text' => $text, 'format' => FORMAT_HTML];
            $form->hintshownumcorrect[$i] = $shownumcorrect;
            $form->hintclearwrong[$i] = $clearwrong;
        }
        return $form;
    }

    /**
     * Draft area holding the test recording, as the file picker leaves it.
     *
     * @return int Draft item id, 0 when no user is logged in.
     */
    protected static function media_draft(): int {
        global $USER;
        if (empty($USER->id)) {
            return 0;
        }
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'tones.wav',
        ], __DIR__ . '/fixtures/tones.wav');
        return $draftid;
    }

    /**
     * In-memory question.
     *
     * @param string $which Test question name.
     * @return qtype_mediatag_question
     */
    protected static function make(string $which): qtype_mediatag_question {
        return question_bank::get_qtype('mediatag')->make_question(self::question_data($which));
    }

    /**
     * Range and tag question.
     *
     * @return qtype_mediatag_question
     */
    public function make_mediatag_question_range(): qtype_mediatag_question {
        return self::make('range');
    }

    /**
     * Range and tag question data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_data_range(): stdClass {
        return self::question_data('range');
    }

    /**
     * Range and tag form data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_form_data_range(): stdClass {
        return self::form_data('range');
    }

    /**
     * Point events question.
     *
     * @return qtype_mediatag_question
     */
    public function make_mediatag_question_point(): qtype_mediatag_question {
        return self::make('point');
    }

    /**
     * Point events question data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_data_point(): stdClass {
        return self::question_data('point');
    }

    /**
     * Point events form data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_form_data_point(): stdClass {
        return self::form_data('point');
    }

    /**
     * Ranges without tags question.
     *
     * @return qtype_mediatag_question
     */
    public function make_mediatag_question_notags(): qtype_mediatag_question {
        return self::make('notags');
    }

    /**
     * Ranges without tags question data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_data_notags(): stdClass {
        return self::question_data('notags');
    }

    /**
     * Ranges without tags form data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_form_data_notags(): stdClass {
        return self::form_data('notags');
    }

    /**
     * Critique question with hybrid grading.
     *
     * @return qtype_mediatag_question
     */
    public function make_mediatag_question_critique(): qtype_mediatag_question {
        return self::make('critique');
    }

    /**
     * Critique question data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_data_critique(): stdClass {
        return self::question_data('critique');
    }

    /**
     * Critique form data.
     *
     * @return stdClass
     */
    public function get_mediatag_question_form_data_critique(): stdClass {
        return self::form_data('critique');
    }

    /**
     * Encode markers as the browser submits them.
     *
     * @param array[] $markers Lists of start, end, tag and note.
     * @return string
     */
    public static function markers(array $markers): string {
        return json_encode(array_map(fn(array $m): array => [
            'start' => $m[0],
            'end' => $m[1] ?? $m[0],
            'tag' => $m[2] ?? 0,
            'note' => $m[3] ?? '',
        ], $markers));
    }
}
