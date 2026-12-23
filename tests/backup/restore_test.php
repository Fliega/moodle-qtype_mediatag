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

namespace qtype_mediatag\backup;

use mod_quiz\question\bank\qbank_helper;
use mod_quiz\quiz_settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_qtype_mediatag_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_qtype_mediatag_plugin::class)]
/**
 * Tests for backup and restore of media annotation questions inside a quiz.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_qtype_mediatag_plugin
 * @covers     \restore_qtype_mediatag_plugin
 */
final class restore_test extends \advanced_testcase {
    /** @var \stdClass Course with the original quiz. */
    private \stdClass $course;

    /** @var \stdClass Original quiz. */
    private \stdClass $quiz;

    /** @var string Link used in the texts of the fixture. */
    private string $link;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        // Restores read the extracted backup directory directly.
        $CFG->keeptempdirectoriesonbackup = true;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $this->course = $this->getDataGenerator()->create_course();
        $this->quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id, 'sumgrades' => 8]);
        $this->link = $CFG->wwwroot . '/mod/quiz/view.php?id=' . $this->quiz->cmid;
    }

    /**
     * Import the fixture questions and add them to the quiz.
     *
     * @param \core\context $context Context of the question category.
     * @return int[] Question ids in fixture order.
     */
    private function import_questions(\core\context $context): array {
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $context->id]);
        $file = make_request_directory() . '/questions.xml';
        $xml = file_get_contents(__DIR__ . '/../fixtures/questions.xml');
        file_put_contents($file, str_replace('@@LINK@@', $this->link, $xml));

        $importer = new \qformat_xml();
        $importer->setCategory($category);
        $importer->setContexts([$context]);
        $importer->setCourse($this->course);
        $importer->setFilename($file);
        $importer->setCatfromfile(false);
        $importer->setContextfromfile(false);
        $importer->setStoponerror(true);
        $importer->set_display_progress(false);
        $this->assertTrue($importer->importprocess());
        $this->assertCount(4, $importer->questionids);
        foreach ($importer->questionids as $id) {
            quiz_add_quiz_question($id, $this->quiz);
        }
        return array_map('intval', $importer->questionids);
    }

    /**
     * Context for questions shared between quizzes: a question bank activity, or the course before Moodle 5.0.
     *
     * @return \core\context
     */
    private function shared_context(): \core\context {
        if (\core_component::get_component_directory('mod_qbank') === null) {
            return \core\context\course::instance((int)$this->course->id);
        }
        $bank = $this->getDataGenerator()->create_module('qbank', ['course' => $this->course->id]);
        return \core\context\module::instance((int)$bank->cmid);
    }

    /**
     * Back up the quiz with user data.
     *
     * @return string Backup id, also the name of the extracted directory.
     */
    private function backup_quiz(): string {
        global $USER;
        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $this->quiz->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        return $backupid;
    }

    /**
     * Restore a backup into a course.
     *
     * @param string $backupid Backup id.
     * @param int $courseid Course id.
     * @return \cm_info The restored quiz.
     */
    private function restore_quiz(string $backupid, int $courseid): \cm_info {
        global $USER;
        $before = get_fast_modinfo($courseid)->get_instances_of('quiz');
        $rc = new \restore_controller(
            $backupid,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        $new = array_diff_key(get_fast_modinfo($courseid)->get_instances_of('quiz'), $before);
        $this->assertCount(1, $new);
        return reset($new);
    }

    /**
     * Question ids of a quiz in slot order.
     *
     * @param \cm_info $cm Quiz.
     * @return int[]
     */
    private function question_ids(\cm_info $cm): array {
        $slots = qbank_helper::get_question_structure((int)$cm->instance, $cm->context);
        return array_values(array_map(fn($slot) => (int)$slot->questionid, $slots));
    }

    /**
     * Stored data of a question without ids, with links to the quiz replaced by a marker.
     *
     * @param int $questionid Question id.
     * @param string $link Link expected in the texts.
     * @return array
     */
    private function snapshot(int $questionid, string $link): array {
        global $DB;
        $data = [];
        foreach (['options' => 'questionid', 'tags' => 'tagno', 'spans' => 'spanno'] as $table => $sort) {
            foreach ($DB->get_records('qtype_mediatag_' . $table, ['questionid' => $questionid], $sort) as $record) {
                unset($record->id, $record->questionid);
                $data[$table][] = str_replace($link, 'LINK', (array)$record);
            }
        }
        $fields = 'id, hint, hintformat, shownumcorrect, clearwrong';
        foreach ($DB->get_records('question_hints', ['questionid' => $questionid], 'id', $fields) as $hint) {
            unset($hint->id);
            $data['hints'][] = (array)$hint;
        }
        $question = \question_bank::load_question($questionid);
        $data['media'] = $question->get_media_file()?->get_contenthash();
        $data['captions'] = $question->get_captions_file()?->get_contenthash();
        return $data;
    }

    /**
     * Every part of the questions survives a restore into another course.
     */
    public function test_restore_into_other_course(): void {
        $ids = $this->import_questions(\core\context\module::instance((int)$this->quiz->cmid));
        $target = $this->getDataGenerator()->create_course();
        $cm = $this->restore_quiz($this->backup_quiz(), (int)$target->id);
        $link = str_replace('id=' . $this->quiz->cmid, 'id=' . $cm->id, $this->link);
        $newids = $this->question_ids($cm);

        $this->assertCount(4, $newids);
        $this->assertEmpty(array_intersect($ids, $newids));
        foreach ($ids as $i => $id) {
            $original = $this->snapshot($id, $this->link);
            $this->assertNotNull($original['media']);
            $this->assertStringContainsString('LINK', $original['options'][0]['incorrectfeedback']);
            $this->assertEquals($original, $this->snapshot($newids[$i], $link));
        }
        $first = $this->snapshot($newids[0], $link);
        $this->assertNotNull($first['captions']);
        $this->assertSame('Pause before the answer, see LINK', $first['spans'][0]['feedback']);
        $this->assertSame(['Hesitation', 'Stress & tone'], array_column($first['tags'], 'label'));
        $this->assertCount(2, $first['hints']);
    }

    /**
     * Shared questions already on the site are reused, also when their options record is missing.
     */
    public function test_restore_reuses_shared_questions(): void {
        global $DB;
        $ids = $this->import_questions($this->shared_context());
        $DB->delete_records('qtype_mediatag_options', ['questionid' => $ids[3]]);
        $tables = ['question', 'qtype_mediatag_options', 'qtype_mediatag_tags', 'qtype_mediatag_spans', 'question_hints'];
        $before = array_map(fn($table) => $DB->count_records($table), $tables);

        $cm = $this->restore_quiz($this->backup_quiz(), (int)$this->course->id);
        $this->assertSame($ids, $this->question_ids($cm));
        $this->assertSame($before, array_map(fn($table) => $DB->count_records($table), $tables));
    }

    /**
     * A shared question whose spans changed since the backup is restored as a separate question.
     */
    public function test_restore_changed_question(): void {
        global $DB;
        $ids = $this->import_questions($this->shared_context());
        $backupid = $this->backup_quiz();
        $DB->set_field('qtype_mediatag_spans', 'endsec', 21, ['questionid' => $ids[0], 'spanno' => 1]);

        $lastid = (int)$DB->get_field('question', 'MAX(id)', []);

        // Which of the two questions the new quiz shows depends on the Moodle version, so look at what was created.
        $this->restore_quiz($backupid, (int)$this->course->id);
        $created = array_keys($DB->get_records_select('question', 'id > ?', [$lastid]));
        $this->assertCount(1, $created);
        $end = $DB->get_field('qtype_mediatag_spans', 'endsec', ['questionid' => $created[0], 'spanno' => 1]);
        $this->assertEqualsWithDelta(19.8, (float)$end, 0.0001);
        $end = $DB->get_field('qtype_mediatag_spans', 'endsec', ['questionid' => $ids[0], 'spanno' => 1]);
        $this->assertEqualsWithDelta(21, (float)$end, 0.0001);
    }

    /**
     * Restored attempts keep their markers and grade the same.
     */
    public function test_restore_attempt(): void {
        $this->import_questions(\core\context\module::instance((int)$this->quiz->cmid));
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $quizobj = quiz_settings::create((int)$this->quiz->id, (int)$student->id);
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
        $quba->set_preferred_behaviour('deferredfeedback');
        $now = time();
        $attempt = quiz_create_attempt($quizobj, 1, false, $now, false, $student->id);
        quiz_start_new_attempt($quizobj, $quba, $attempt, 1, $now);
        quiz_attempt_save_started($quizobj, $quba, $attempt);
        $response = [
            'markers' => '[{"start":14.2,"end":19.8,"tag":1,"note":""},{"start":30,"end":32.5,"tag":1,"note":""}]',
            'plays' => '2',
        ];
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $quba->process_action(1, $response, $now);
        $quba->finish_all_questions($now);
        \question_engine::save_questions_usage_by_activity($quba);
        // One target of weight 1 is right, the one of weight 2.5 has the wrong tag and earns half.
        $this->assertEqualsWithDelta(2.25 / 3.5, $quba->get_question_fraction(1), 0.0001);

        $target = $this->getDataGenerator()->create_course();
        $cm = $this->restore_quiz($this->backup_quiz(), (int)$target->id);
        $attempts = quiz_get_user_attempts((int)$cm->instance, $student->id, 'all', true);
        $this->assertCount(1, $attempts);
        $restored = \question_engine::load_questions_usage_by_activity(reset($attempts)->uniqueid);
        $this->assertSame($this->question_ids($cm)[0], (int)$restored->get_question(1, false)->id);
        $data = $restored->get_question_attempt(1)->get_last_qt_data();
        $this->assertSame($response['markers'], $data['markers']);
        $this->assertSame('2', (string)$data['plays']);
        $restored->regrade_question(1);
        $this->assertEqualsWithDelta(2.25 / 3.5, $restored->get_question_fraction(1), 0.0001);
    }

    /**
     * Unusable values in an edited backup are replaced and duplicate rows are skipped.
     */
    public function test_restore_edited_backup(): void {
        global $DB;
        $this->import_questions(\core\context\module::instance((int)$this->quiz->cmid));
        $backupid = $this->backup_quiz();
        $file = make_backup_temp_directory($backupid) . '/questions.xml';
        $xml = file_get_contents($file);
        $changes = [
            '~<interactionmode>range_tag</interactionmode>~' => '<interactionmode>unknown</interactionmode>',
            '~<maxmarkers>20</maxmarkers>~' => '<maxmarkers>99999</maxmarkers>',
            '~\s*<autoweight>0.7\d*</autoweight>~' => '',
            '~<label>Hesitation</label>~' => '<label>&lt;b&gt;Hesitation&lt;/b&gt;</label>',
            '~<colorhex>\#0072B2</colorhex>~' => '<colorhex>red;}</colorhex>',
            '~<tagno>2</tagno>(\s*<label>)~' => '<tagno>1</tagno>$1',
            '~<startsec>14.2\d*</startsec>~' => '<startsec>-5</startsec>',
        ];
        foreach ($changes as $pattern => $replacement) {
            $xml = preg_replace($pattern, $replacement, $xml, 1, $count);
            $this->assertSame(1, $count, $pattern);
        }
        file_put_contents($file, $xml);

        $target = $this->getDataGenerator()->create_course();
        $id = $this->question_ids($this->restore_quiz($backupid, (int)$target->id))[0];
        $options = $DB->get_record('qtype_mediatag_options', ['questionid' => $id], '*', MUST_EXIST);
        $this->assertSame('range_tag', $options->interactionmode);
        $this->assertEquals(100, $options->maxmarkers);
        $this->assertEquals(0.7, $options->autoweight);
        $tags = array_values($DB->get_records('qtype_mediatag_tags', ['questionid' => $id]));
        $this->assertCount(1, $tags);
        $this->assertSame('Hesitation', $tags[0]->label);
        $this->assertSame('#0072B2', $tags[0]->colorhex);
        $this->assertEquals(0, $DB->get_field('qtype_mediatag_spans', 'startsec', ['questionid' => $id, 'spanno' => 1]));
    }
}
