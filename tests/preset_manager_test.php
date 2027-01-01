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

use qtype_mediatag\event\preset_created;
use qtype_mediatag\event\preset_deleted;
use qtype_mediatag\event\preset_updated;
use qtype_mediatag\local\preset_manager;
use qtype_mediatag\local\schema_reconciler;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\local\preset_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\event\preset_base::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\observer::class)]
/**
 * Tests for the tag presets.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\local\preset_manager
 * @covers     \qtype_mediatag\event\preset_base
 * @covers     \qtype_mediatag\observer
 */
final class preset_manager_test extends \advanced_testcase {
    /**
     * Two tags in the format the manager accepts.
     *
     * @return array
     */
    private function tags(): array {
        return [
            ['label' => 'Hesitation', 'colorhex' => '#e69f00', 'icon' => 'square'],
            (object)['label' => '  ', 'colorhex' => '#000000', 'icon' => 'circle'],
            (object)['label' => 'Repair', 'colorhex' => 'not a colour', 'icon' => 'unknown'],
        ];
    }

    /**
     * Create, list, update and delete a preset, with events and cache refresh.
     */
    public function test_crud_and_events(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $category = $this->getDataGenerator()->create_category();
        $context = \core\context\coursecat::instance((int)$category->id);

        $sink = $this->redirectEvents();
        $id = preset_manager::create($context, ' Phonetics ', $this->tags());
        $this->assertSame([], preset_manager::list_for_context(\core\context\system::instance()));

        $presets = preset_manager::list_for_context($context);
        $this->assertCount(1, $presets);
        $preset = $presets[$id];
        $this->assertSame('Phonetics', $preset->name);
        $this->assertSame((int)$user->id, $preset->usermodified);
        $this->assertCount(2, $preset->tags);
        $this->assertSame('#E69F00', $preset->tags[0]->colorhex);
        $this->assertSame('Repair', $preset->tags[1]->label);
        $this->assertSame('#E69F00', $preset->tags[1]->colorhex);
        $this->assertSame('square', $preset->tags[1]->icon);

        preset_manager::update($id, 'Pronunciation', [['label' => 'Stress']]);
        $this->assertSame('Pronunciation', preset_manager::list_for_context($context)[$id]->name);

        preset_manager::delete($id);
        $this->assertSame([], preset_manager::list_for_context($context));

        $events = $sink->get_events();
        $this->assertCount(3, $events);
        $this->assertInstanceOf(preset_created::class, $events[0]);
        $this->assertInstanceOf(preset_updated::class, $events[1]);
        $this->assertInstanceOf(preset_deleted::class, $events[2]);
        foreach ($events as $event) {
            $this->assertSame($id, (int)$event->objectid);
            $this->assertSame((int)$context->id, (int)$event->contextid);
            $this->assertSame((int)$user->id, (int)$event->userid);
            $this->assertFalse($event->other['automatic']);
            $this->assertEventContextNotUsed($event);
        }
    }

    /**
     * Presets offered in a course come from the site and every category above it.
     */
    public function test_available_for(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $parent = $this->getDataGenerator()->create_category();
        $child = $this->getDataGenerator()->create_category(['parent' => $parent->id]);
        $other = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $child->id]);

        $site = preset_manager::create(\core\context\system::instance(), 'Site', [['label' => 'A']]);
        $top = preset_manager::create(\core\context\coursecat::instance((int)$parent->id), 'Top', [['label' => 'B']]);
        $near = preset_manager::create(\core\context\coursecat::instance((int)$child->id), 'Near', [['label' => 'C']]);
        preset_manager::create(\core\context\coursecat::instance((int)$other->id), 'Elsewhere', [['label' => 'D']]);

        $available = preset_manager::available_for(\core\context\course::instance((int)$course->id));
        $this->assertSame([$site, $top, $near], array_keys($available));
    }

    /**
     * Category names are escaped once, or left plain for output that is escaped later.
     */
    public function test_context_name(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category(['name' => 'Arts & Sciences']);
        $context = \core\context\coursecat::instance((int)$category->id);
        $this->assertSame('Arts &amp; Sciences', preset_manager::context_name($context));
        $this->assertSame('Arts & Sciences', preset_manager::context_name($context, false));
    }

    /**
     * Presets need a name, a tag and a site or category context.
     */
    public function test_invalid_input(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $system = \core\context\system::instance();
        try {
            preset_manager::create($system, 'Empty', [['label' => ' ']]);
            $this->fail('A preset without tags was accepted.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('at least one tag', $e->getMessage());
        }
        $course = $this->getDataGenerator()->create_course();
        $this->expectException(\coding_exception::class);
        preset_manager::create(\core\context\course::instance((int)$course->id), 'Course', [['label' => 'A']]);
    }

    /**
     * Deleting a category removes its presets.
     */
    public function test_category_deleted(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $context = \core\context\coursecat::instance((int)$category->id);
        preset_manager::create($context, 'Gone', [['label' => 'A']]);
        $contextid = (int)$context->id;

        \core_course_category::get((int)$category->id)->delete_full(false);
        $this->assertSame(0, $GLOBALS['DB']->count_records(preset_manager::TABLE, ['contextid' => $contextid]));
    }

    /**
     * A table that lacks a field is rebuilt and keeps its rows.
     */
    public function test_schema_reconciler(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $dbman = $DB->get_manager();
        $id = preset_manager::create(\core\context\system::instance(), 'Kept', [['label' => 'A']]);
        $this->assertSame([], schema_reconciler::reconcile());

        $table = new \xmldb_table(preset_manager::TABLE);
        $dbman->drop_key($table, new \xmldb_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']));
        $dbman->drop_field($table, new \xmldb_field('usermodified'));

        $notices = schema_reconciler::reconcile();
        $legacy = schema_reconciler::legacy_name(preset_manager::TABLE);
        try {
            $this->assertCount(1, $notices);
            $this->assertSame('qtype_mediatag_old_presets', $legacy);
            $this->assertTrue($dbman->table_exists($legacy));
            $record = $DB->get_record(preset_manager::TABLE, ['id' => $id], '*', MUST_EXIST);
            $this->assertSame('Kept', $record->name);
            $this->assertEquals(0, $record->usermodified);
            $this->assertSame([$legacy], schema_reconciler::legacy_tables());
            $newid = preset_manager::create(\core\context\system::instance(), 'After', [['label' => 'B']]);
            $this->assertGreaterThan($id, $newid);
        } finally {
            $dbman->drop_table(new \xmldb_table($legacy));
        }
    }

    /**
     * Names and labels are stored as typed, without tags, and a label of tags alone does not count.
     */
    public function test_signs_in_names(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $system = \core\context\system::instance();
        $id = preset_manager::create($system, ' Trends with p<0.05 <b>& more</b> ', [['label' => 'n<30'], ['label' => '<b></b>']]);
        $preset = preset_manager::list_for_context($system)[$id];
        $this->assertSame('Trends with p<0.05 & more', $preset->name);
        $this->assertSame(['n<30'], array_column($preset->tags, 'label'));
        $this->expectException(\invalid_parameter_exception::class);
        preset_manager::create($system, '<i></i>', [['label' => 'A']]);
    }
}
