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
use question_bank;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->libdir . '/xmlize.php');
require_once($CFG->dirroot . '/question/type/mediatag/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag::class)]
/**
 * Tests for the question type: saving, loading, deleting, statistics and Moodle XML.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag
 */
final class questiontype_test extends \advanced_testcase {
    /**
     * A question category in a context that can hold questions on every supported version.
     *
     * @return \stdClass
     */
    private function category(): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        $context = \core\context\course::instance($course->id);
        if (\core_component::get_component_directory('mod_qbank') !== null) {
            $bank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
            $context = \core\context\module::instance((int)$bank->cmid);
        }
        return $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $context->id]);
    }

    /**
     * Create a test question in the database.
     *
     * @param string $which Test question name.
     * @param array $overrides Form data overrides.
     * @return \stdClass Question data loaded back from the database.
     */
    private function create(string $which, array $overrides = []): \stdClass {
        $overrides['category'] = $this->category()->id;
        $question = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question('mediatag', $which, $overrides);
        return question_bank::load_question_data((int)$question->id);
    }

    /**
     * Basic properties.
     */
    public function test_properties(): void {
        $qtype = question_bank::get_qtype('mediatag');
        $this->assertSame('mediatag', $qtype->name());
        $this->assertTrue($qtype->is_manual_graded());
        $this->assertTrue($qtype->can_analyse_responses());
        $this->assertSame(0, $qtype->get_random_guess_score(new \stdClass()));
        $this->assertTrue($qtype->is_question_manual_graded((object)['options' => (object)['gradingmethod' => 'hybrid']], ''));
        $this->assertFalse($qtype->is_question_manual_graded((object)['options' => (object)['gradingmethod' => 't_iou']], ''));
    }

    /**
     * Every test question saves, loads and grades its own correct response.
     *
     * @param string $which Test question name.
     * @param float $fraction Fraction of the correct response.
     * @dataProvider question_provider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('question_provider')]
    public function test_save_and_load(string $which, float $fraction): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create($which);
        $expected = test_question_maker::get_question_data('mediatag', $which);
        foreach (\qtype_mediatag::OPTION_FIELDS as $field) {
            if ($field !== 'waveform') {
                $this->assertEquals($expected->options->$field, $data->options->$field, $field);
            }
        }
        $this->assertSame(
            array_column(array_values($expected->options->tags), 'label'),
            array_column(array_values($data->options->tags), 'label')
        );
        $fields = ['spanno', 'spantype', 'startsec', 'endsec', 'gracebuffer', 'tagno', 'weight', 'feedback'];
        foreach (array_values($data->options->spans) as $i => $span) {
            $want = array_values($expected->options->spans)[$i];
            foreach ($fields as $field) {
                $this->assertEquals($want->$field, $span->$field, $field);
            }
        }
        $this->assertCount(count($expected->hints), $data->hints);
        $this->assertSame('<p>Well heard.</p>', $data->options->correctfeedback);

        $question = question_bank::load_question((int)$data->id);
        $this->assertSame('tones.wav', $question->get_media_file()->get_filename());
        $this->assertNull($question->get_captions_file());
        $this->assertSame('audio', $question->mediatype);
        $this->assertEqualsWithDelta($fraction, $question->grade_response($question->get_correct_response())[0], 1e-9);
    }

    /**
     * Data for {@see test_save_and_load()}.
     *
     * @return array
     */
    public static function question_provider(): array {
        return [
            'range' => ['range', 1.0],
            'point' => ['point', 1.0],
            'notags' => ['notags', 1.0],
            'critique' => ['critique', 0.6],
        ];
    }

    /**
     * Blank tag and span rows are skipped and tag references follow the renumbering.
     */
    public function test_save_renumbers(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create('range', [
            'taglabel' => ['Hesitation', '', 'Stress'],
            'tagcolour' => ['#0072B2', '', 'not a colour'],
            'tagicon' => ['circle', '', 'nonsense'],
            'spantype' => ['target', 'target', 'distractor', 'target'],
            'spanstart' => ['00:14.2', '', '1:02.5', '70'],
            'spanend' => ['00:19.8', '', '1:00', ''],
            'spangrace' => ['-1', '', '0', '0,5'],
            'spantag' => ['3', '0', '1', '1'],
            'spanweight' => ['2', '1', '5', '0'],
            'spanfeedback' => ['<b>Good</b>, but p<0.05 & "n<x"', '', '', ''],
        ]);
        $tags = array_values($data->options->tags);
        $this->assertSame(['Hesitation', 'Stress'], array_column($tags, 'label'));
        $this->assertSame(['1', '2'], array_map('strval', array_column($tags, 'tagno')));
        $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $tags[1]->colorhex);

        $spans = array_values($data->options->spans);
        $this->assertCount(3, $spans);
        $this->assertSame([1, 2, 3], array_map('intval', array_column($spans, 'spanno')));
        // Row 3 of the tag form is tag 2 once the blank row is gone.
        $this->assertEquals(2, $spans[0]->tagno);
        $this->assertEquals(0, $spans[0]->gracebuffer);
        $this->assertSame('Good, but p<0.05 & "n<x"', $spans[0]->feedback);
        // Start and end are put in order; distractors carry no weight.
        $this->assertEquals(60, $spans[1]->startsec);
        $this->assertEquals(62.5, $spans[1]->endsec);
        $this->assertEquals(0, $spans[1]->weight);
        // A missing end makes a point; the smallest weight is kept above zero.
        $this->assertEquals(70, $spans[2]->endsec);
        $this->assertEquals(0.5, $spans[2]->gracebuffer);
        $this->assertEquals(0.001, $spans[2]->weight);
    }

    /**
     * Labels that do not come from the form, as in an import, are stored without markup.
     */
    public function test_tag_labels_are_cleaned(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $labels = ['Hesitation<img src=x>', '<b>Stress</b> & tone', 'Significant (p<0.05) & n>30'];
        $data = $this->create('range', ['taglabel' => $labels]);
        $labels = array_column(array_values($data->options->tags), 'label');
        $this->assertSame(['Hesitation', 'Stress & tone', 'Significant (p<0.05) & n>30'], $labels);
    }

    /**
     * Questions without tags store none, whatever the form sent.
     */
    public function test_notags_mode_stores_no_tags(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create('notags', ['taglabel' => ['Ignored'], 'tagcolour' => [''], 'tagicon' => ['']]);
        $this->assertSame([], $data->options->tags);
    }

    /**
     * Missing options fall back to defaults so the question still works.
     */
    public function test_missing_options(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create('range');
        $DB->delete_records('qtype_mediatag_options', ['questionid' => $data->id]);
        question_bank::notify_question_edited((int)$data->id);
        $data = question_bank::load_question_data((int)$data->id);
        $this->assertTrue($data->options->missing);
        $this->assertSame('range_tag', $data->options->interactionmode);
        $question = question_bank::load_question((int)$data->id);
        $this->assertTrue($question->optionsmissing);
        $this->assertCount(2, $question->targets);
    }

    /**
     * Deleting a question removes its rows.
     */
    public function test_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create('range');
        question_delete_question((int)$data->id);
        foreach (['options', 'tags', 'spans'] as $table) {
            $this->assertFalse($DB->record_exists('qtype_mediatag_' . $table, ['questionid' => $data->id]), $table);
        }
    }

    /**
     * Response classes offered to the statistics report.
     */
    public function test_get_possible_responses(): void {
        $qtype = question_bank::get_qtype('mediatag');
        $responses = $qtype->get_possible_responses(test_question_maker::get_question_data('mediatag', 'range'));
        $this->assertSame([1, 2], array_keys($responses));
        $this->assertSame(['identified', 'wrongtag', 'missed', ''], array_keys($responses[1]));
        $this->assertSame(0.5, $responses[1]['wrongtag']->fraction);
        $this->assertSame('Event 1 (00:14.2–00:19.8): identified', $responses[1]['identified']->responseclass);

        $responses = $qtype->get_possible_responses(test_question_maker::get_question_data('mediatag', 'notags'));
        $this->assertSame(['identified', 'missed', ''], array_keys($responses[3]));
    }

    /**
     * Moodle XML export and import keep every option, tag, span and hint.
     */
    public function test_xml_round_trip(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create('range');
        $exporter = new \qformat_xml();
        $xml = $exporter->writequestion($data);
        $this->assertStringContainsString('<interactionmode>range_tag</interactionmode>', $xml);
        $this->assertStringContainsString('Stress & tone', $xml);

        $importer = new \qformat_xml();
        // Moodle 5.1 replaced xmlize() with the parser class.
        $xmldata = class_exists(\core\xml_parser::class) ? (new \core\xml_parser())->parse($xml) : xmlize($xml);
        $imported = $importer->try_importing_using_qtypes($xmldata['question'], null, null, 'mediatag');
        $this->assertSame('mediatag', $imported->qtype);
        $this->assertEquals(0.65, $imported->tiouthreshold);
        $this->assertSame(['Hesitation', 'Stress & tone'], $imported->taglabel);
        $this->assertSame(['target', 'target', 'distractor'], $imported->spantype);
        $this->assertEquals([14.2, 30, 40], $imported->spanstart);
        $this->assertEquals([1, 2, 0], $imported->spantag);
        $this->assertSame('A normal breath', $imported->spanfeedback[2]);
        $this->assertCount(2, $imported->hint);
        $this->assertSame('<p>Well heard.</p>', $imported->correctfeedback['text']);

        $other = ['@' => ['type' => 'multichoice']];
        $this->assertFalse(question_bank::get_qtype('mediatag')->import_from_xml($other, null, $importer));
    }

    /**
     * A file can be edited by hand: numbers that no column holds are bounded instead of ending in a database error.
     */
    public function test_numbers_too_large_for_the_database(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create('point', [
            'mediaduration' => '1e999',
            'strictwindow' => '1e30',
            'maxwindow' => '100000',
            'kofnrequired' => '99999999999',
            'maxplays' => '1e999',
            'spanstart' => ['99999999999999999999:00:00'],
            'spanend' => ['99999999999999999999:00:00'],
            'spangrace' => ['1e999'],
            'spanweight' => ['123456789'],
        ]);
        $this->assertEquals(999999999, $data->options->mediaduration);
        $this->assertEquals(99999, $data->options->strictwindow);
        $this->assertEquals(99999, $data->options->maxwindow);
        $this->assertEquals(9999, $data->options->kofnrequired);
        $this->assertEquals(20, $data->options->maxplays);
        $span = reset($data->options->spans);
        $this->assertEquals([999999999, 999999999, 99999, 99999], [
            $span->startsec, $span->endsec, $span->gracebuffer, $span->weight,
        ]);
    }

    /**
     * Control characters, pasted from another program, must not make the exported file unreadable.
     */
    public function test_xml_with_control_characters(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->create('range', [
            'taglabel' => ["Hesi\x0Btation", 'Stress & tone: p<0.05'],
            'spanfeedback' => ["Too\x07 fast when p<0.05", '', ''],
        ]);
        $xml = (new \qformat_xml())->writequestion($data);
        $xmldata = class_exists(\core\xml_parser::class) ? (new \core\xml_parser())->parse($xml) : xmlize($xml);
        $imported = (new \qformat_xml())->try_importing_using_qtypes($xmldata['question'], null, null, 'mediatag');
        $this->assertSame(['Hesitation', 'Stress & tone: p<0.05'], $imported->taglabel);
        $this->assertSame('Too fast when p<0.05', $imported->spanfeedback[0]);
    }
}
