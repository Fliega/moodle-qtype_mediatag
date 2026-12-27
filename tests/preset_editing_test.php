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

namespace qtype_mediatag;

use qtype_mediatag\local\preset_manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/mediatag/edit_mediatag_form.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag_edit_form::class)]
/**
 * Tests for tag presets in the question editor and the defaults kept for new questions.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag
 * @covers     \qtype_mediatag_edit_form
 */
final class preset_editing_test extends \advanced_testcase {
    /** @var \core\context\coursecat Category above the question bank. */
    private \core\context\coursecat $categorycontext;

    /** @var \core\context\module Context of the question bank. */
    private \core\context\module $bankcontext;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $category = $generator->create_category(['name' => 'Arts & Sciences']);
        $course = $generator->create_course(['category' => $category->id]);
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $this->categorycontext = \core\context\coursecat::instance((int)$category->id);
        $this->bankcontext = \core\context\module::instance((int)$quiz->cmid);
    }

    #[\Override]
    protected function tearDown(): void {
        $_POST = [];
        parent::tearDown();
    }

    /**
     * Editing form of a new question in the question bank.
     *
     * @return \qtype_mediatag_edit_form
     */
    private function new_question_form(): \qtype_mediatag_edit_form {
        global $PAGE;
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $this->bankcontext->id]);
        $question = (object)[
            'qtype' => 'mediatag',
            'category' => $category->id,
            'contextid' => $this->bankcontext->id,
            'createdby' => 2,
            'questiontext' => '',
            'formoptions' => (object)['canedit' => true, 'canmove' => true, 'cansaveasnew' => false, 'repeatelements' => true],
        ];
        $contexts = new \core_question\local\bank\question_edit_contexts($this->bankcontext);
        return new \qtype_mediatag_edit_form(new \moodle_url('/'), $question, $category, $contexts);
    }

    /**
     * Submitted data of a question that is also stored as a preset.
     *
     * @param int $contextid Context chosen for the preset.
     * @return \stdClass
     */
    private function form_data(int $contextid): \stdClass {
        $feedback = ['text' => '', 'format' => FORMAT_HTML];
        return (object)[
            'id' => 987654,
            'context' => $this->bankcontext,
            'interactionmode' => 'range_tag',
            'gradingmethod' => 't_iou',
            'correctfeedback' => $feedback,
            'partiallycorrectfeedback' => $feedback,
            'incorrectfeedback' => $feedback,
            'taglabel' => ['Stress', '', 'Pause'],
            'tagcolour' => ['#E69F00', '', ''],
            'tagicon' => ['square', '', ''],
            'savepresetname' => 'Phonetics',
            'savepresetcontext' => $contextid,
        ];
    }

    /**
     * The form of a preset shows the stored colours and icons, and saving it without a change keeps them.
     */
    public function test_edit_preset_keeps_colours_and_icons(): void {
        $id = preset_manager::create($this->categorycontext, 'Own colours', [
            ['label' => 'Stress', 'colorhex' => '#009E73', 'icon' => 'star'],
            ['label' => 'Pause', 'colorhex' => '#000000', 'icon' => 'circle'],
        ]);
        $before = preset_manager::get($id);
        $form = new form\preset_form(null, ['tagcount' => 2]);
        $form->set_preset($before);
        $fields = [];
        parse_str(http_build_query($this->shown_values($form), '', '&'), $fields);
        $tags = preset_manager::tags_from_form((object)$fields);
        preset_manager::update($id, 'Own colours', $tags);
        $this->assertEquals($before->tags, preset_manager::get($id)->tags);
    }

    /**
     * Values of all tag fields of a form.
     *
     * @param \moodleform $form Form.
     * @return string[] Values by full name.
     */
    private function shown_values(\moodleform $form): array {
        $quickform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
        $values = [];
        foreach (range(0, 1) as $row) {
            foreach ($quickform->getElement("tagrow[$row]")->getElements() as $element) {
                $value = $element->getValue();
                $values[$element->getName()] = (string)(is_array($value) ? reset($value) : $value);
            }
        }
        return $values;
    }

    /**
     * Applying a preset adds rows for its tags and fills them in.
     */
    public function test_apply_preset(): void {
        $tags = [];
        for ($i = 1; $i <= 7; $i++) {
            $tags[] = ['label' => 'Tag number ' . $i];
        }
        $id = preset_manager::create($this->categorycontext, 'Seven tags', $tags);

        $html = $this->new_question_form()->render();
        $this->assertStringContainsString('<optgroup label="Arts &amp; Sciences">', $html);
        $this->assertStringNotContainsString('Tag number 1', $html);

        $_POST = ['applypresetid' => $id, 'applypreset' => 'Apply', 'notags' => 4];
        $html = $this->new_question_form()->render();
        foreach ($tags as $tag) {
            $this->assertStringContainsString('value="' . $tag['label'] . '"', $html);
        }
    }

    /**
     * A preset from an unrelated category is not applied.
     */
    public function test_apply_preset_not_offered(): void {
        $other = $this->getDataGenerator()->create_category();
        $id = preset_manager::create(\core\context\coursecat::instance((int)$other->id), 'Elsewhere', [['label' => 'Hidden tag']]);
        $_POST = ['applypresetid' => $id, 'applypreset' => 'Apply', 'notags' => 4];
        $this->assertStringNotContainsString('Hidden tag', $this->new_question_form()->render());
    }

    /**
     * Saving a question stores its tags as a preset in the chosen category.
     */
    public function test_save_preset_with_question(): void {
        global $DB;
        $data = $this->form_data((int)$this->categorycontext->id);
        (new \qtype_mediatag())->save_question_options($data);
        $this->assertEquals(2, $DB->count_records('qtype_mediatag_tags', ['questionid' => $data->id]));

        $presets = array_values(preset_manager::list_for_context($this->categorycontext));
        $this->assertCount(1, $presets);
        $this->assertSame('Phonetics', $presets[0]->name);
        $this->assertSame(['Stress', 'Pause'], array_column($presets[0]->tags, 'label'));
    }

    /**
     * A category that is not above the question is refused.
     */
    public function test_save_preset_in_unrelated_category(): void {
        $other = $this->getDataGenerator()->create_category();
        $data = $this->form_data((int)\core\context\coursecat::instance((int)$other->id)->id);
        $this->expectException(\coding_exception::class);
        (new \qtype_mediatag())->save_question_options($data);
    }

    /**
     * Saving a preset needs the capability in the chosen category.
     */
    public function test_save_preset_without_capability(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $data = $this->form_data((int)$this->categorycontext->id);
        $this->expectException(\required_capability_exception::class);
        (new \qtype_mediatag())->save_question_options($data);
    }

    /**
     * Percentages are remembered for new questions as fractions.
     */
    public function test_defaults_for_new_questions(): void {
        $qtype = new \qtype_mediatag();
        $qtype->save_defaults_for_new_questions((object)[
            'defaultmark' => 1,
            'penalty' => 0.1,
            'gradingmethod' => 't_iou',
            'tiouthresholdpercent' => '65',
            'fppenaltypercent' => '12,5',
        ]);
        $this->assertEquals(0.65, $qtype->get_default_value('tiouthreshold', 0.5));
        $this->assertEquals(0.125, $qtype->get_default_value('fppenalty', 0.25));
        $this->assertSame('t_iou', $qtype->get_default_value('gradingmethod', 'k_of_n'));
    }
}
