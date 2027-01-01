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

namespace qtype_mediatag;

use qtype_mediatag_test_helper as helper;
use question_state;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/mediatag/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag_question::class)]
/**
 * Attempts at the question with the standard behaviours.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag_question
 */
final class walkthrough_test extends \qbehaviour_walkthrough_test_base {
    /**
     * Deferred feedback: the attempt is graded when it is finished.
     */
    public function test_deferred_feedback(): void {
        $this->start_attempt_at_question(test_question_maker::make_question('mediatag', 'range'), 'deferredfeedback', 2);
        $this->check_current_state(question_state::$todo);
        $this->check_current_mark(null);

        $this->process_submission(['markers' => helper::markers([[14.5, 19.5]]), 'plays' => 1]);
        $this->check_current_state(question_state::$invalid);

        $this->process_submission(['markers' => helper::markers([[14.5, 19.5, 1], [30, 32.5, 1]]), 'plays' => 2]);
        $this->check_current_state(question_state::$complete);

        // A changed play count alone is saved, so the play limit survives page changes.
        $steps = $this->quba->get_question_attempt($this->slot)->get_num_steps();
        $this->process_submission(['markers' => helper::markers([[14.5, 19.5, 1], [30, 32.5, 1]]), 'plays' => 3]);
        $this->assertSame($steps + 1, $this->quba->get_question_attempt($this->slot)->get_num_steps());

        $this->finish();
        $this->check_current_state(question_state::$gradedpartial);
        $this->check_current_mark(2 * 2.25 / 3.5);
        $this->assertSame(
            '00:14.5–00:19.5 [Hesitation]; 00:30.0–00:32.5 [Hesitation]',
            $this->quba->get_response_summary($this->slot)
        );
    }

    /**
     * Interactive with multiple tries: hints, try again and the penalty.
     */
    public function test_interactive(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        $this->start_attempt_at_question($question, 'interactive', 2);
        $this->check_current_state(question_state::$todo);
        $this->assertSame(3, $this->quba->get_question_attempt($this->slot)->get_last_behaviour_var('_triesleft'));

        $this->process_submission(['markers' => helper::markers([[14.5, 19.5, 1], [50, 52, 1]]), '-submit' => 1]);
        $this->check_current_state(question_state::$todo);
        $this->check_current_mark(null);
        $this->assertSame(2, $this->quba->get_question_attempt($this->slot)->get_last_behaviour_var('_triesleft'));

        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission(['markers' => $question->get_correct_response()['markers'], '-submit' => 1]);
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(2 * (1 - 0.3333333));
    }

    /**
     * Immediate feedback on a point question.
     */
    public function test_immediate_feedback_point(): void {
        $this->start_attempt_at_question(test_question_maker::make_question('mediatag', 'point'), 'immediatefeedback', 2);
        $this->process_submission(['markers' => helper::markers([[7, 7, 1]]), '-submit' => 1]);
        $this->check_current_state(question_state::$gradedpartial);
        $this->check_current_mark(1.0);
    }

    /**
     * Hybrid questions wait for the teacher, who adds the mark for the observations.
     */
    public function test_hybrid_manual_grading(): void {
        $this->start_attempt_at_question(test_question_maker::make_question('mediatag', 'critique'), 'deferredfeedback', 2);
        $this->process_submission(['markers' => helper::markers([[8, 12, 2, 'Rising pitch at the end']]), 'plays' => 1]);
        $this->check_current_state(question_state::$complete);
        $this->finish();
        $this->check_current_state(question_state::$needsgrading);
        $this->check_current_mark(null);

        $this->manual_grade('Placement right, critique thin.', 1.6, FORMAT_HTML);
        $this->check_current_state(question_state::$mangrpartial);
        $this->check_current_mark(1.6);
    }

    /**
     * An empty attempt is not gradable and earns nothing.
     */
    public function test_no_response(): void {
        $this->start_attempt_at_question(test_question_maker::make_question('mediatag', 'notags'), 'deferredfeedback', 2);
        $this->process_submission(['markers' => '', 'plays' => 0]);
        $this->check_current_state(question_state::$todo);
        $this->finish();
        $this->check_current_state(question_state::$gaveup);
        $this->check_current_mark(null);
    }

    /**
     * The history names every step, also one without markers: played only, and everything deleted again.
     */
    public function test_history(): void {
        $this->start_attempt_at_question(test_question_maker::make_question('mediatag', 'range'), 'deferredfeedback', 2);
        $this->process_submission(['markers' => '', 'plays' => 1]);
        $this->process_submission(['markers' => helper::markers([[14.5, 19.5, 1]]), 'plays' => 1]);
        $this->process_submission(['markers' => '', 'plays' => 1]);
        $attempt = $this->get_question_attempt();
        $actions = array_map([$attempt, 'summarise_action'], iterator_to_array($attempt->get_step_iterator(), false));
        $this->assertCount(4, $actions);
        $this->assertSame('Saved: 00:14.5–00:19.5 [Hesitation]', $actions[2]);
        $this->assertStringNotContainsString('{$a}', implode(' ', $actions));
        $this->finish();
        $this->check_current_state(question_state::$gaveup);
    }
}
