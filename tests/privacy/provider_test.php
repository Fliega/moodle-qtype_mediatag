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

namespace qtype_mediatag\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use qtype_mediatag\local\preset_manager;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\privacy\provider::class)]
/**
 * Tests for the privacy provider.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Contexts, export and deletion of preset authorship.
     */
    public function test_presets(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $author = $generator->create_user();
        $other = $generator->create_user();
        $category = $generator->create_category();
        $context = \core\context\coursecat::instance((int)$category->id);

        $this->setUser($author);
        $id = preset_manager::create($context, 'Phonetics, p<0.05 & more', [['label' => 'Stress']]);
        $this->setUser($other);
        preset_manager::create($context, 'Other', [['label' => 'Pause']]);

        $contextlist = provider::get_contexts_for_userid((int)$author->id);
        $this->assertSame([(int)$context->id], array_map('intval', $contextlist->get_contextids()));

        $userlist = new userlist($context, 'qtype_mediatag');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([(int)$author->id, (int)$other->id], array_map('intval', $userlist->get_userids()));

        $approved = new approved_contextlist($author, 'qtype_mediatag', [(int)$context->id]);
        provider::export_user_data($approved);
        $data = writer::with_context($context)->get_data([get_string('privacy:path:presets', 'qtype_mediatag')]);
        $this->assertCount(1, $data->presets);
        $this->assertSame('Phonetics, p<0.05 & more', $data->presets[0]->name);

        provider::delete_data_for_user($approved);
        $this->assertEquals(0, $DB->get_field(preset_manager::TABLE, 'usermodified', ['id' => $id]));
        $this->assertEquals(1, $DB->count_records(preset_manager::TABLE, ['usermodified' => $other->id]));

        provider::delete_data_for_users(new approved_userlist($context, 'qtype_mediatag', [(int)$other->id]));
        $this->assertEquals(0, $DB->count_records_select(preset_manager::TABLE, 'usermodified > 0'));
        $this->assertEquals(2, $DB->count_records(preset_manager::TABLE));
    }

    /**
     * Saved defaults are exported as readable preferences.
     */
    public function test_export_user_preferences(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        set_user_preference('qtype_mediatag_interactionmode', 'point_spot', $user);
        set_user_preference('qtype_mediatag_fppenalty', '0.25', $user);

        provider::export_user_preferences((int)$user->id);
        $prefs = writer::with_context(\core\context\system::instance())->get_user_preferences('qtype_mediatag');
        $this->assertSame(get_string('mode_point_spot', 'qtype_mediatag'), $prefs->interactionmode->value);
        $this->assertSame('25%', $prefs->fppenalty->value);
    }
}
