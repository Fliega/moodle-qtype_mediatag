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
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/mediatag/tests/helper.php');

/**
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_mediatag_sample_data {
    /**
     * Form data of the questions: every mode and grading method.
     *
     * @return stdClass[]
     */
    public function forms(): array {
        $changes = [
            ['range', 'Ranges: overlap, three plays, no seeking ahead', []],
            ['range', 'Ranges: overlap, full credit', ['tiouscoring' => 'full', 'maxplays' => 0, 'noseekahead' => 0]],
            ['range', 'Ranges: two of two', ['gradingmethod' => 'k_of_n', 'kofnrequired' => 2]],
            ['range', 'Ranges "A & B": p<0.05', ['taglabel' => ['Zögern & "Pause"', '停顿'], 'spangrace' => ['0', '0', '0'],
                'spanstart' => ['14.123', '30.005', '40'], 'spanend' => ['19.877', '32.4999', '42']]],
            ['point', 'Points: proximity', []],
            ['point', 'Points: one of one', ['gradingmethod' => 'k_of_n', 'kofnrequired' => 1]],
            ['notags', 'No tags: two of three', []],
            ['notags', 'No tags: overlap', ['gradingmethod' => 't_iou', 'tiouscoring' => 'proportional']],
            ['critique', 'Critique: graded by the teacher', []],
        ];
        $helper = new qtype_mediatag_test_helper();
        $forms = [];
        foreach ($changes as [$which, $name, $values]) {
            $form = $helper->{'get_mediatag_question_form_data_' . $which}();
            foreach (['name' => $name] + $values as $field => $value) {
                $form->$field = $value;
            }
            $forms[] = $form;
        }
        return $forms;
    }

    /**
     * Answer of one kind to a question.
     *
     * @param qtype_mediatag_question $question Question of an attempt.
     * @param string $kind One of right, partly, wrong and empty.
     * @return string[]
     */
    public function answer(qtype_mediatag_question $question, string $kind): array {
        if ($kind === 'empty') {
            return ['markers' => '', 'plays' => '1'];
        }
        $markers = json_decode($question->get_correct_response()['markers'], true);
        if ($kind === 'partly' && count($markers) > 1) {
            array_pop($markers);
        } else if ($kind === 'partly') {
            // The only event is marked a little too late.
            $markers[0]['start'] += 1.4;
            $markers[0]['end'] += 1.4;
        } else if ($kind === 'wrong') {
            $markers = [['start' => 50, 'end' => 52.5, 'tag' => $markers[0]['tag'], 'note' => '']];
        }
        foreach ($markers as $index => $marker) {
            $markers[$index]['note'] = 'Rate <90 per minute, "slow" & steady: p<0.05';
        }
        return ['markers' => json_encode($markers), 'plays' => '2'];
    }
}
