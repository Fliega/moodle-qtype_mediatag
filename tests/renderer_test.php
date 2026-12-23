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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/question/type/mediatag/renderer.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag_renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\output\player::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\output\review_tracks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\output\js_config::class)]
/**
 * Tests for what students and teachers see, using the questions of the backup fixture.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag_renderer
 * @covers     \qtype_mediatag\output\player
 * @covers     \qtype_mediatag\output\review_tracks
 * @covers     \qtype_mediatag\output\js_config
 */
final class renderer_test extends \qbehaviour_walkthrough_test_base {
    /** @var int[] Question ids by name. */
    private array $ids = [];

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \core\context\course::instance($this->getDataGenerator()->create_course()->id);
        if (\core_component::get_component_directory('mod_qbank') !== null) {
            $course = $this->getDataGenerator()->create_course();
            $bank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
            $context = \core\context\module::instance((int)$bank->cmid);
        }
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $context->id]);
        $importer = new \qformat_xml();
        $importer->setCategory($category);
        $importer->setContexts([$context]);
        $importer->setFilename(__DIR__ . '/fixtures/questions.xml');
        $importer->setCatfromfile(false);
        $importer->setContextfromfile(false);
        $importer->setStoponerror(true);
        $importer->set_display_progress(false);
        $this->assertTrue($importer->importprocess());
        $names = ['range', 'point', 'notags', 'critique'];
        $this->ids = array_combine($names, array_map('intval', $importer->questionids));
    }

    /**
     * Start an attempt.
     *
     * @param string $name Fixture question.
     * @param string $behaviour Behaviour name.
     */
    private function start(string $name, string $behaviour = 'deferredfeedback'): void {
        $this->start_attempt_at_question(\question_bank::load_question($this->ids[$name]), $behaviour, 2);
    }

    /**
     * Encode markers as the browser does.
     *
     * @param array[] $markers Lists of start, end, tag and note.
     * @return string
     */
    private static function markers(array $markers): string {
        return json_encode(array_map(fn(array $m): array => [
            'start' => $m[0],
            'end' => $m[1],
            'tag' => $m[2] ?? 0,
            'note' => $m[3] ?? '',
        ], $markers));
    }

    /**
     * Render the question with everything a review can show, except what is hidden by name.
     *
     * @param string[] $hidden Display options to hide.
     * @return string
     */
    private function review(array $hidden = []): string {
        $this->displayoptions->readonly = true;
        foreach (['correctness', 'feedback', 'rightanswer', 'numpartscorrect', 'generalfeedback'] as $option) {
            $this->displayoptions->$option = in_array($option, $hidden, true)
                ? \question_display_options::HIDDEN : \question_display_options::VISIBLE;
        }
        $this->render();
        return $this->currentoutput;
    }

    /**
     * During the attempt, the page holds the tools and nothing about the targets.
     */
    public function test_attempt_does_not_reveal_the_answer(): void {
        $this->start('range');
        $this->render();
        $html = $this->currentoutput;
        $this->assertStringContainsString('data-qmtag-action="markend"', $html);
        $this->assertStringContainsString('<audio', $html);
        $this->assertStringContainsString('clip.wav', $html);
        $this->assertStringContainsString('Stress &amp; tone', $html);
        $this->assertStringNotContainsString('data-qmtag-start', $html);
        foreach (['14.2', '19.8', '32.5', 'Pause before', 'Wrong stress', 'normal breath', 'tiou'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
        // Speed is locked and three plays are allowed.
        $this->assertStringNotContainsString('data-qmtag-region="speed"', $html);
        $this->assertStringContainsString('data-qmtag-region="playsleft"', $html);
        $config = $this->config($html);
        $this->assertSame(3, $config['maxplays']);
        $this->assertTrue($config['noseekahead']);
        $this->assertCount(20, $config['waveform']);
        $this->assertSame('Stress & tone', $config['tags'][1]['label']);
        $this->assertSame('{no}', substr($config['strings']['markerdelete'], -4));
    }

    /**
     * The captions of an audio question are in the page only together with the transcript.
     */
    public function test_captions_follow_the_transcript_setting(): void {
        foreach ([['audio', true, true], ['audio', false, false], ['video', false, true]] as [$type, $transcript, $expected]) {
            $question = \question_bank::load_question($this->ids['range']);
            $this->assertNotNull($question->get_captions_file());
            $question->mediatype = $type;
            $question->showtranscript = $transcript;
            $this->start_attempt_at_question($question, 'deferredfeedback', 2);
            $this->render();
            $this->assertSame($expected, str_contains($this->currentoutput, '<track'));
            $this->assertSame($expected, str_contains($this->currentoutput, '/captions/'));
            $this->assertSame($transcript, str_contains($this->currentoutput, 'data-qmtag-region="transcript"'));
            $this->assertStringContainsString('/media/', $this->currentoutput);
        }
    }

    /**
     * Settings in the page.
     *
     * @param string $html Rendered question.
     * @return array
     */
    private function config(string $html): array {
        $this->assertSame(1, preg_match('/data-qmtag-config="([^"]*)"/', $html, $matches));
        return json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * A saved response comes back into the hidden fields.
     */
    public function test_saved_response_is_restored(): void {
        $this->start('critique');
        $note = 'He said "yes" & <left>';
        $this->process_submission(['markers' => self::markers([[8.0, 12.0, 2, $note]]), 'plays' => 1]);
        $this->render();
        $this->assertSame(1, preg_match('/name="[^"]*_markers" value="([^"]*)"/', $this->currentoutput, $matches));
        $markers = json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), true);
        $this->assertCount(1, $markers);
        $this->assertSame(2, $markers[0]['tag']);
        $this->assertStringStartsWith('He said "yes" &', $markers[0]['note']);
        $this->assertStringContainsString('<textarea', $this->currentoutput);
    }

    /**
     * Point questions have one button and no end column.
     */
    public function test_point_mode_tools(): void {
        $this->start('point');
        $this->render();
        $this->assertStringContainsString('Drop a pin here', $this->currentoutput);
        $this->assertStringNotContainsString('data-qmtag-action="markend"', $this->currentoutput);
        $this->assertStringNotContainsString('data-qmtag-field="end"', $this->currentoutput);
    }

    /**
     * The review compares the markers with the answer key.
     */
    public function test_review_tracks(): void {
        $this->start('range');
        $this->process_submission([
            // Exact, right place with the wrong tag, and on the distractor.
            'markers' => self::markers([[14.2, 19.8, 1], [30.0, 32.5, 1], [40.0, 42.0, 1]]),
            'plays' => 2,
        ]);
        $this->finish();
        $html = $this->review();
        $this->assertMatchesRegularExpression('/qmtag-block qmtag-correct"\s+style="left: 23.667%; width: 9.333%;/', $html);
        $this->assertStringContainsString('qmtag-block qmtag-partial', $html);
        $this->assertStringContainsString('qmtag-block qmtag-incorrect', $html);
        $this->assertStringContainsString('Right event, wrong tag', $html);
        $this->assertStringContainsString('Look-alike, not an event', $html);
        $this->assertStringContainsString('Found by marker 2', $html);
        $this->assertStringContainsString('qmtag-key qmtag-distractor', $html);
        $this->assertStringContainsString(
            'The events are at: 00:14.2–00:19.8 [Hesitation]; 00:30.0–00:32.5 [Stress &amp; tone]',
            $html
        );
        $this->assertStringContainsString('Partly right.', $html);
        $this->assertStringNotContainsString('data-qmtag-action="markend"', $html);
        // Playback is free after the attempt.
        $config = $this->config($html);
        $this->assertSame(0, $config['maxplays']);
        $this->assertFalse($config['lockspeed']);
        $this->assertSame('', $config['storagekey']);
    }

    /**
     * Each part of the review depends on its review option.
     */
    public function test_review_options(): void {
        $this->start('range');
        $this->process_submission(['markers' => self::markers([[14.2, 19.8, 1], [40.0, 42.0, 1]])]);
        $this->finish();

        $html = $this->review(['correctness', 'feedback', 'rightanswer', 'numpartscorrect']);
        $this->assertStringContainsString('00:14.2 to 00:19.8', $html);
        foreach (['qmtag-correct', 'qmtag-incorrect', 'Answer key', 'normal breath', 'Pause before', '00:30.0'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $html);
        }

        $html = $this->review(['rightanswer']);
        $this->assertStringContainsString('A normal breath', $html);
        $this->assertStringContainsString('qmtag-correct', $html);
        $this->assertStringNotContainsString('Answer key', $html);
        $this->assertStringNotContainsString('Wrong stress', $html);
    }

    /**
     * Clearing wrong markers keeps the response readable and the play count.
     */
    public function test_clear_wrong(): void {
        $this->start('range', 'interactive');
        $response = ['markers' => self::markers([[14.2, 19.8, 1], [50.0, 52.0, 2]]), 'plays' => 2, '-submit' => 1];
        $this->process_submission($response);
        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission($response);
        $html = $this->review(['rightanswer']);
        $this->assertSame(1, preg_match('/<input[^>]*name="[^"]*_markers"[^>]*>/', $html, $input));
        $this->assertSame(1, preg_match('/value="([^"]*)"/', $input[0], $value));
        $markers = json_decode(html_entity_decode($value[1], ENT_QUOTES | ENT_HTML5), true);
        $this->assertCount(1, $markers);
        $this->assertSame(14.2, $markers[0]['start']);
        $this->assertSame(1, preg_match('/<input[^>]*name="[^"]*_plays"[^>]*value="2"/', $html));
        // The attempt goes on, so the play limit still counts.
        $this->assertSame(3, $this->config($html)['maxplays']);
    }

    /**
     * Teachers see the automatic part while they grade, students never do.
     */
    public function test_hybrid_suggestion(): void {
        $this->start('critique');
        $this->process_submission(['markers' => self::markers([[8.0, 12.0, 2, 'Open question'], [30.0, 31.0, 1, 'Unsure']])]);
        $this->finish();
        $this->check_current_state(\question_state::$needsgrading);

        $html = $this->review();
        $this->assertStringContainsString('Open question', $html);
        $this->assertStringNotContainsString('qmtag-suggestion', $html);
        $this->assertStringNotContainsString('Well heard.', $html);

        // One of one events found minus a quarter for the stray marker, times 60% of 2 marks.
        $this->displayoptions->manualcomment = \question_display_options::EDITABLE;
        $html = $this->review();
        $this->assertStringContainsString('placement and tags: 0.90 (of up to 1.20)', $html);
        $this->assertStringContainsString('1 of 1 events identified, 1 markers without an event.', $html);

        // As for essays, the manual grading behaviour shows only the teacher's comment and the general feedback.
        $this->manual_grade('Good', 2, FORMAT_HTML);
        $html = $this->review();
        $this->assertStringContainsString('Good', $html);
        $this->assertStringNotContainsString('Well heard.', $html);
        $this->assertStringNotContainsString('qmtag-correct', $html);
    }

    /**
     * An unanswered question can be reviewed.
     */
    public function test_review_without_markers(): void {
        $this->start('notags');
        $this->finish();
        $html = $this->review();
        $this->assertStringContainsString('No markers were placed.', $html);
        $this->assertStringContainsString('Missed', $html);
    }

    /**
     * A question without its recording says so instead of failing.
     */
    public function test_missing_media(): void {
        get_file_storage()->delete_area_files(
            \question_bank::load_question($this->ids['range'])->contextid,
            'qtype_mediatag',
            'media',
            $this->ids['range']
        );
        $this->start('range');
        $this->render();
        $this->assertStringContainsString('recording or the settings of this question are missing', $this->currentoutput);
        $this->assertStringNotContainsString('data-qmtag-config', $this->currentoutput);
    }
}
