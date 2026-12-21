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
 * Renderer of the media timestamp annotation question type.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\output\player;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/rendererbase.php');

/**
 * Generates the output for media timestamp annotation questions.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_mediatag_renderer extends qtype_with_combined_feedback_renderer {
    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_mediatag_question $question */
        $question = $qa->get_question();
        $output = html_writer::div($question->format_questiontext($qa), 'qtext');

        if ($question->optionsmissing || !$question->get_media_file()) {
            return $output . $this->output->notification(get_string('errordatamissing', 'qtype_mediatag'), 'error', false);
        }

        $player = new player($qa, $options);
        $output .= $this->render_from_template('qtype_mediatag/player', $player->export_for_template($this->output));
        if ($qa->get_state() === question_state::$invalid) {
            $error = $question->get_validation_error($qa->get_last_qt_data());
            $output .= html_writer::nonempty_tag('div', s($error), ['class' => 'validationerror']);
        }
        $this->page->requires->js_call_amd(
            $options->readonly ? 'qtype_mediatag/review' : 'qtype_mediatag/student_mediatag',
            'init',
            [$player->get_id()]
        );
        return $output;
    }

    #[\Override]
    public function clear_wrong(question_attempt $qa) {
        $response = $qa->get_last_qt_data();
        if (!$response) {
            return '';
        }
        /** @var qtype_mediatag_question $question */
        $question = $qa->get_question();
        $response = $question->clear_wrong_from_response($response);
        $output = '';
        // The base class escapes twice, which would break the JSON of the markers.
        foreach (['markers', 'plays'] as $name) {
            $output .= html_writer::empty_tag('input', [
                'type' => 'hidden',
                'name' => $qa->get_qt_field_name($name),
                'value' => $response[$name] ?? '',
            ]);
        }
        return $output;
    }

    #[\Override]
    protected function specific_feedback(question_attempt $qa) {
        $state = $qa->get_state();
        if ($state->is_finished() && $state->get_feedback_class() === '') {
            // Waiting for the teacher: there is no overall outcome to comment on yet.
            return '';
        }
        return $this->combined_feedback($qa);
    }

    #[\Override]
    protected function correct_response(question_attempt $qa) {
        /** @var qtype_mediatag_question $question */
        $question = $qa->get_question();
        if (!$question->targets) {
            return '';
        }
        $targets = array_map(fn($target): string => s($question->describe_span($target)), $question->targets);
        return get_string('correctanswer', 'qtype_mediatag', implode('; ', $targets));
    }

    #[\Override]
    public function manual_comment(question_attempt $qa, question_display_options $options) {
        /** @var qtype_mediatag_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        if (
            $options->manualcomment != question_display_options::EDITABLE || !$question->is_hybrid()
                || !$question->is_gradable_response($response)
        ) {
            return '';
        }
        $dp = $options->markdp;
        $result = $question->grade_details($response);
        return $this->render_from_template('qtype_mediatag/hybrid_suggestion', [
            'suggestion' => get_string('hybridsuggestion', 'qtype_mediatag', (object)[
                'mark' => $qa->format_fraction_as_mark($question->get_hybrid_suggested_fraction($response), $dp),
                'automax' => $qa->format_fraction_as_mark($question->autoweight, $dp),
                'manualmax' => $qa->format_fraction_as_mark(1 - $question->autoweight, $dp),
                'max' => $qa->format_max_mark($dp),
            ]),
            'details' => get_string('hybriddetails', 'qtype_mediatag', (object)[
                'identified' => $result->count_identified(),
                'targets' => count($result->targets),
                'stray' => $result->count_false_positives(),
            ]),
        ]);
    }
}
