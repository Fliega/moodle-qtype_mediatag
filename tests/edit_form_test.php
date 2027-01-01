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
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/mediatag/edit_mediatag_form.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag_edit_form::class)]
/**
 * Tests that the editing form shows the stored values of a question.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag_edit_form
 */
final class edit_form_test extends \advanced_testcase {
    /**
     * Fields with a default in a repeated group keep their stored value.
     *
     * Moodle stores the defaults of repeated fields under their full names, which win over the
     * lists the form receives for an existing question.
     */
    public function test_stored_values_win_over_defaults(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $context = \core\context\module::instance((int)$quiz->cmid);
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
        $id = (int)reset($importer->questionids);
        $DB->set_field('qtype_mediatag_tags', 'colorhex', '#009E73', ['questionid' => $id, 'tagno' => 2]);
        $DB->set_field('qtype_mediatag_tags', 'icon', 'star', ['questionid' => $id, 'tagno' => 2]);
        $spans = array_keys($DB->get_records('qtype_mediatag_spans', ['questionid' => $id], 'id'));
        $DB->update_record('qtype_mediatag_spans', ['id' => $spans[0], 'startsec' => 14.123, 'endsec' => 3719.87]);
        // Another plugin may have loaded, and so cached, the question when it was created.
        \question_bank::notify_question_edited($id);

        $question = \question_bank::load_question_data($id);
        $question->formoptions = (object)['canedit' => true, 'canmove' => true, 'cansaveasnew' => true, 'repeatelements' => true];
        $question->beingcopied = false;
        $contexts = new \core_question\local\bank\question_edit_contexts($context);
        $form = new \qtype_mediatag_edit_form(new \moodle_url('/'), $question, $category, $contexts);
        $form->set_data($question);
        $mform = (new \ReflectionProperty($form, '_form'))->getValue($form);

        $value = fn(string $group): array => $mform->getElement($group)->getValue();
        $this->assertSame('1.5', $value('spantiming[0]')['spangrace[0]']);
        $this->assertSame('0.5', $value('spantiming[1]')['spangrace[1]']);
        $this->assertSame('2.5', $value('spanscoring[1]')['spanweight[1]']);
        $this->assertSame('0', $value('spanscoring[2]')['spanweight[2]']);
        $this->assertSame(['#009E73'], $value('tagrow[1]')['tagcolour[1]']);
        $this->assertSame(['star'], $value('tagrow[1]')['tagicon[1]']);
        // Times keep all digits, because they are saved again.
        $this->assertSame('00:14.123', $value('spantiming[0]')['spanstart[0]']);
        $this->assertSame('1:01:59.87', $value('spantiming[0]')['spanend[0]']);
        $this->assertSame(14.123, \qtype_mediatag\local\timeutil::parse('00:14.123'));
        $this->assertMatchesRegularExpression('/^\d\d:\d\d\.\d$/', $value('spantiming[1]')['spanstart[1]']);
        // Blank rows still get their defaults.
        $this->assertSame('1', $value('spanscoring[3]')['spanweight[3]']);
        $this->assertSame(['#0072B2'], $value('tagrow[0]')['tagcolour[0]']);
        $this->assertSame(['#009E73'], $value('tagrow[2]')['tagcolour[2]']);
    }

    /**
     * Tag labels in the list of expected tags are text, also when a stored label holds markup.
     */
    public function test_tag_labels_are_escaped_in_the_tag_list(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $context = \core\context\module::instance((int)$quiz->cmid);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category(['contextid' => $context->id]);
        $id = (int)$generator->create_question('mediatag', 'range', ['category' => $category->id])->id;
        $label = '</option></select><img src=x>';
        $DB->set_field('qtype_mediatag_tags', 'label', $label, ['questionid' => $id, 'tagno' => 1]);
        \question_bank::notify_question_edited($id);

        $question = \question_bank::load_question_data($id);
        $question->formoptions = (object)['canedit' => true, 'canmove' => true, 'cansaveasnew' => true, 'repeatelements' => true];
        $question->beingcopied = false;
        $contexts = new \core_question\local\bank\question_edit_contexts($context);
        $form = new \qtype_mediatag_edit_form(new \moodle_url('/'), $question, $category, $contexts);
        $mform = (new \ReflectionProperty($form, '_form'))->getValue($form);
        $html = $mform->getElement('spanscoring[0]')->getElements()[0]->toHtml();
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString(s($label), $html);
        $this->assertStringContainsString('Stress &amp; tone', $html);
    }

    /**
     * Form of a stored question.
     *
     * @param array $options Columns of the options to change first.
     * @return \qtype_mediatag_edit_form
     */
    private function stored_question_form(array $options = []): \qtype_mediatag_edit_form {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $context = \core\context\module::instance((int)$quiz->cmid);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category(['contextid' => $context->id]);
        $id = (int)$generator->create_question('mediatag', 'point', ['category' => $category->id])->id;
        foreach ($options as $name => $value) {
            $DB->set_field('qtype_mediatag_options', $name, $value, ['questionid' => $id]);
        }
        \question_bank::notify_question_edited($id);
        $question = \question_bank::load_question_data($id);
        $question->formoptions = (object)['canedit' => true, 'canmove' => true, 'cansaveasnew' => true, 'repeatelements' => true];
        $question->beingcopied = false;
        $contexts = new \core_question\local\bank\question_edit_contexts($context);
        $form = new \qtype_mediatag_edit_form(new \moodle_url('/'), $question, $category, $contexts);
        $form->set_data($question);
        return $form;
    }

    /**
     * Percentages are shown as they were typed, not as 7.000000000000001.
     */
    public function test_percentages(): void {
        $form = $this->stored_question_form(['fppenalty' => 0.07, 'tagpartial' => 0.333, 'autoweight' => 0.29]);
        $mform = (new \ReflectionProperty($form, '_form'))->getValue($form);
        $this->assertSame('7', $mform->getElementValue('fppenaltypercent'));
        $this->assertSame('33.3', $mform->getElementValue('tagpartialpercent'));
        $this->assertSame('29', $mform->getElementValue('autoweightpercent'));
    }

    /**
     * Numbers that the database cannot hold are named at their field.
     */
    public function test_large_numbers(): void {
        $form = $this->stored_question_form();
        $data = [
            'interactionmode' => 'point_spot', 'gradingmethod' => 'proximity', 'mediaduration' => '60', 'maxmarkers' => 20,
            'tiouthresholdpercent' => '50', 'tagpartialpercent' => '50', 'fppenaltypercent' => '25', 'autoweightpercent' => '70',
            'strictwindow' => '0,5', 'maxwindow' => '1,5', 'taglabel' => ['Whistle'], 'spantype' => ['target'],
            'spanstart' => ['5,25'], 'spanend' => [''], 'spangrace' => ['0,5'], 'spantag' => [1], 'spanweight' => ['1,5'],
            'category' => '1,1', 'name' => 'Whistle', 'questiontext' => ['text' => 'x'], 'defaultmark' => 1,
        ];
        $wrong = fn(array $changes): array => array_keys(array_diff_key(
            $form->validation($changes + $data, []),
            ['media' => 1, 'category' => 1]
        ));
        $this->assertSame([], $wrong([]));
        $this->assertSame(['mediaduration'], $wrong(['mediaduration' => '1e12']));
        $this->assertSame(['strictwindow'], $wrong(['strictwindow' => '100000', 'maxwindow' => '200000']));
        $this->assertSame(['maxwindow'], $wrong(['maxwindow' => '1e999']));
        $this->assertSame(['spantiming[0]'], $wrong(['spangrace' => ['123456']]));
        $this->assertSame(['spanscoring[0]'], $wrong(['spanweight' => ['123456']]));
        $this->assertSame(['tagrow[1]'], $wrong(['taglabel' => ['p<0.05', 'P<0.05'], 'spantag' => [1]]));
    }
}
