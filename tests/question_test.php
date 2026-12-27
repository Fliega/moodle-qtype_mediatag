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

use qtype_mediatag\grading\span;
use qtype_mediatag_test_helper as helper;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/mediatag/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag_question::class)]
/**
 * Unit tests for the question definition: completeness, grading and response handling.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag_question
 */
final class question_test extends \advanced_testcase {
    /**
     * Range question response: first target found, second found with the wrong tag.
     *
     * @return array
     */
    private static function partly_right(): array {
        return ['markers' => helper::markers([[14.5, 19.5, 1], [30, 32.5, 1]]), 'plays' => 1];
    }

    /**
     * Expected data and the correct response.
     */
    public function test_expected_data_and_correct_response(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        $this->assertSame(['markers' => PARAM_RAW, 'plays' => PARAM_INT], $question->get_expected_data());
        $correct = $question->get_correct_response();
        $this->assertSame(
            '[{"start":14.2,"end":19.8,"tag":1,"note":""},{"start":30.0,"end":32.5,"tag":2,"note":""}]',
            $correct['markers']
        );
        [$fraction, $state] = $question->grade_response($correct);
        $this->assertSame(1.0, $fraction);
        $this->assertSame(\question_state::$gradedright, $state);

        $notags = test_question_maker::make_question('mediatag', 'notags');
        $this->assertFalse($notags->uses_tags());
        $this->assertStringContainsString('"tag":0', $notags->get_correct_response()['markers']);
        $empty = test_question_maker::make_question('mediatag', 'notags');
        $empty->targets = [];
        $this->assertSame([], $empty->get_correct_response());
    }

    /**
     * Completeness and validation messages for each mode.
     */
    public function test_completeness(): void {
        $range = test_question_maker::make_question('mediatag', 'range');
        $this->assertFalse($range->is_complete_response([]));
        $this->assertFalse($range->is_gradable_response(['markers' => '[]']));
        $this->assertSame(get_string('errornomarkers', 'qtype_mediatag'), $range->get_validation_error([]));

        $notag = ['markers' => helper::markers([[14.5, 19.5]])];
        $this->assertFalse($range->is_complete_response($notag));
        $this->assertTrue($range->is_gradable_response($notag));
        $this->assertSame(get_string('errormissingtag', 'qtype_mediatag', '00:14.5–00:19.5'), $range->get_validation_error($notag));
        $this->assertTrue($range->is_complete_response(self::partly_right()));
        $this->assertSame('', $range->get_validation_error(self::partly_right()));

        // Tags are optional when spotting points.
        $point = test_question_maker::make_question('mediatag', 'point');
        $this->assertTrue($point->is_complete_response(['markers' => helper::markers([[5]])]));

        $critique = test_question_maker::make_question('mediatag', 'critique');
        $nonote = ['markers' => helper::markers([[8, 12, 2]])];
        $this->assertFalse($critique->is_complete_response($nonote));
        $this->assertSame(
            get_string('errormissingnote', 'qtype_mediatag', '00:08.0–00:12.0 [Stress & tone]'),
            $critique->get_validation_error($nonote)
        );
        $this->assertTrue($critique->is_complete_response(['markers' => helper::markers([[8, 12, 2, 'Rising pitch']])]));
    }

    /**
     * Grading with the composite formula, the distractor penalty and the part count.
     */
    public function test_grade_response(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        [$fraction, $state] = $question->grade_response(self::partly_right());
        // Weighted credit: 1 * 1 + 2.5 * 0.5 out of 3.5.
        $this->assertEqualsWithDelta(2.25 / 3.5, $fraction, 1e-9);
        $this->assertSame(\question_state::$gradedpartial, $state);
        $this->assertSame([1, 2], $question->get_num_parts_right(self::partly_right()));

        $withstray = ['markers' => helper::markers([[14.5, 19.5, 1], [30, 32.5, 1], [40.5, 41.5, 1]])];
        [$fraction] = $question->grade_response($withstray);
        $this->assertEqualsWithDelta((2.25 - 0.25 * 1.75) / 3.5, $fraction, 1e-9);
        $result = $question->grade_details($withstray);
        $this->assertSame('A normal breath', $result->markers[3]->distractor->feedback);

        [$fraction, $state] = $question->grade_response(['markers' => helper::markers([[50, 55, 1]])]);
        $this->assertSame(0.0, $fraction);
        $this->assertSame(\question_state::$gradedwrong, $state);
    }

    /**
     * Point and K of N questions.
     */
    public function test_grade_other_modes(): void {
        $point = test_question_maker::make_question('mediatag', 'point');
        $this->assertSame(1.0, $point->grade_response(['markers' => helper::markers([[5.25, 5.25, 1]])])[0]);
        // Strict window 0.75 + 0.25 grace, maximum 2.25 + 0.25: 1.75 s away is half way down.
        $this->assertEqualsWithDelta(0.5, $point->grade_response(['markers' => helper::markers([[7, 7, 1]])])[0], 1e-9);

        $notags = test_question_maker::make_question('mediatag', 'notags');
        $this->assertSame(1.0, $notags->grade_response(['markers' => helper::markers([[3, 6], [13.5, 16]])])[0]);
        $this->assertSame(0.5, $notags->grade_response(['markers' => helper::markers([[23, 26]])])[0]);
    }

    /**
     * Hybrid questions go to manual grading and suggest the automatic share.
     */
    public function test_hybrid(): void {
        $critique = test_question_maker::make_question('mediatag', 'critique');
        $this->assertTrue($critique->is_hybrid());
        $response = ['markers' => helper::markers([[8, 12, 2, 'Rising pitch']])];
        [$fraction, $state] = $critique->grade_response($response);
        $this->assertEqualsWithDelta(0.6, $fraction, 1e-9);
        $this->assertSame(\question_state::$gradedpartial, $state);
        $this->assertEqualsWithDelta(0.6, $critique->get_hybrid_suggested_fraction($response), 1e-9);

        $qa = new \question_attempt($critique, 0);
        $this->assertInstanceOf(\qbehaviour_manualgraded::class, $critique->make_behaviour($qa, 'deferredfeedback'));
        $range = test_question_maker::make_question('mediatag', 'range');
        $this->assertFalse($range->is_hybrid());
        $qa = new \question_attempt($range, 0);
        $this->assertInstanceOf(\qbehaviour_deferredfeedback::class, $range->make_behaviour($qa, 'deferredfeedback'));
    }

    /**
     * The right answer earns full marks also when an event is not on a full tenth of a second.
     */
    public function test_right_answer_of_precise_events(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        $question->targets = [1 => new span(1, span::TYPE_TARGET, 14.123, 19.877, 0.0, 1, 1.0, '')];
        $this->assertSame(1.0, $question->grade_response($question->get_correct_response())[0]);
    }

    /**
     * Markers hold tag numbers: regrading is refused when tags changed places or the mode changed, not after a new name.
     */
    public function test_regrade_with_changed_tags(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        $labels = fn(string ...$labels): array => array_map(
            fn(string $label): \stdClass => (object)['label' => $label],
            array_combine(range(1, count($labels)), $labels)
        );
        $other = clone $question;
        $this->assertNull($other->validate_can_regrade_with_other_version($question));
        $other->tags = $labels('Hesitation', 'Emphasis', 'Breath');
        $this->assertNull($other->validate_can_regrade_with_other_version($question));
        foreach ([$labels('Stress & tone', 'Hesitation'), $labels('Breath', 'Hesitation', 'Stress & tone')] as $moved) {
            $other->tags = $moved;
            $issue = get_string('regradeissuetags', 'qtype_mediatag');
            $this->assertSame($issue, $other->validate_can_regrade_with_other_version($question));
            $this->assertSame($issue, $question->validate_can_regrade_with_other_version($other));
        }
        $point = test_question_maker::make_question('mediatag', 'point');
        $this->assertSame(
            get_string('regradeissuemode', 'qtype_mediatag'),
            $point->validate_can_regrade_with_other_version($question)
        );
    }

    /**
     * Summaries, response comparison and clearing wrong markers.
     */
    public function test_response_handling(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        $this->assertNull($question->summarise_response([]));
        $this->assertSame(
            '00:14.5–00:19.5 [Hesitation]; 00:30.0–00:32.5 [Hesitation]',
            $question->summarise_response(self::partly_right())
        );

        $critique = test_question_maker::make_question('mediatag', 'critique');
        $this->assertSame(
            '00:08.0–00:12.0 [Stress & tone] (note: Rising pitch)',
            $critique->summarise_response(['markers' => helper::markers([[8, 12, 2, 'Rising pitch']])])
        );
        $point = test_question_maker::make_question('mediatag', 'point');
        $this->assertSame('00:05.2', $point->summarise_response(['markers' => helper::markers([[5.2]])]));

        $same = ['markers' => helper::markers([[30, 32.5, 1], [14.5, 19.5, 1]]), 'plays' => 1];
        $this->assertTrue($question->is_same_response(self::partly_right(), $same));
        $this->assertFalse($question->is_same_response(self::partly_right(), ['plays' => 2] + $same));
        $other = ['markers' => helper::markers([[1, 2, 1]]), 'plays' => 1];
        $this->assertFalse($question->is_same_response(self::partly_right(), $other));

        $cleared = $question->clear_wrong_from_response(['markers' => helper::markers([[14.5, 19.5, 1], [50, 52, 1]])]);
        $this->assertSame('[{"start":14.5,"end":19.5,"tag":1,"note":""}]', $cleared['markers']);
    }

    /**
     * Response classification for the statistics report.
     */
    public function test_classify_response(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        $classified = $question->classify_response(self::partly_right());
        $this->assertSame([1, 2], array_keys($classified));
        $this->assertSame('identified', $classified[1]->responseclassid);
        $this->assertSame(1.0, $classified[1]->fraction);
        $this->assertSame('wrongtag', $classified[2]->responseclassid);
        $this->assertSame(0.5, $classified[2]->fraction);
        $this->assertSame('Event 2 (00:30.0–00:32.5): found with the wrong tag', $classified[2]->response);
        $this->assertSame('missed', $question->classify_response([])[1]->responseclassid);
    }

    /**
     * Only the question's own files and its feedback areas are served.
     */
    public function test_check_file_access(): void {
        $question = test_question_maker::make_question('mediatag', 'range');
        $question->id = 42;
        $qa = new \question_attempt($question, 0);
        $options = new \question_display_options();
        $this->assertTrue($question->check_file_access($qa, $options, 'qtype_mediatag', 'media', [42], false));
        $this->assertTrue($question->check_file_access($qa, $options, 'qtype_mediatag', 'captions', [42], false));
        $this->assertFalse($question->check_file_access($qa, $options, 'qtype_mediatag', 'media', [43], false));
        $this->assertFalse($question->check_file_access($qa, $options, 'qtype_mediatag', 'other', [42], false));

        // Without the transcript, an audio player has no use for the captions. A video shows them.
        $question->showtranscript = false;
        $this->assertTrue($question->check_file_access($qa, $options, 'qtype_mediatag', 'media', [42], false));
        $this->assertFalse($question->check_file_access($qa, $options, 'qtype_mediatag', 'captions', [42], false));
        $question->mediatype = 'video';
        $this->assertTrue($question->check_file_access($qa, $options, 'qtype_mediatag', 'captions', [42], false));
        $this->assertFalse($question->check_file_access($qa, $options, 'qtype_mediatag', 'captions', [43], false));
    }
}
