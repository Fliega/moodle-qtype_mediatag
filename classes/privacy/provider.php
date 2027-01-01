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

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use qtype_mediatag\local\plain_text;
use qtype_mediatag\local\preset_manager;

/**
 * Privacy provider of the media annotation question type.
 *
 * Responses are stored by the question engine and covered by core_question. This plugin stores
 * who last changed each tag preset and the defaults a teacher last used for new questions.
 *
 * Presets are shared site or category data. Deleting a user's data therefore keeps the preset
 * and removes the link to the user.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /** @var string[] Defaults remembered as user preferences, without the component prefix. */
    public const PREFERENCES = [
        'defaultmark', 'penalty', 'interactionmode', 'gradingmethod', 'tiouthreshold', 'tagpartial', 'fppenalty', 'maxmarkers',
    ];

    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(preset_manager::TABLE, [
            'usermodified' => 'privacy:metadata:presets:usermodified',
            'name' => 'privacy:metadata:presets:name',
            'timecreated' => 'privacy:metadata:presets:timecreated',
            'timemodified' => 'privacy:metadata:presets:timemodified',
        ], 'privacy:metadata:presets');
        foreach (self::PREFERENCES as $name) {
            $collection->add_user_preference('qtype_mediatag_' . $name, 'privacy:preference:' . $name);
        }
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            'SELECT DISTINCT contextid FROM {' . preset_manager::TABLE . '} WHERE usermodified = :userid',
            ['userid' => $userid]
        );
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        $level = (int)$context->contextlevel;
        if ($level !== CONTEXT_SYSTEM && $level !== CONTEXT_COURSECAT) {
            return;
        }
        $userlist->add_from_sql(
            'usermodified',
            'SELECT usermodified FROM {' . preset_manager::TABLE . '} WHERE contextid = :contextid AND usermodified > 0',
            ['contextid' => $context->id]
        );
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $records = $DB->get_records(
                preset_manager::TABLE,
                ['contextid' => $context->id, 'usermodified' => $userid],
                'name ASC, id ASC',
                'id, name, timecreated, timemodified'
            );
            if (!$records) {
                continue;
            }
            $presets = [];
            foreach ($records as $record) {
                $presets[] = (object)[
                    'name' => plain_text::format($record->name, ['context' => $context]),
                    'timecreated' => transform::datetime((int)$record->timecreated),
                    'timemodified' => transform::datetime((int)$record->timemodified),
                ];
            }
            writer::with_context($context)->export_data(
                [get_string('privacy:path:presets', 'qtype_mediatag')],
                (object)['presets' => $presets]
            );
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        $DB->set_field(preset_manager::TABLE, 'usermodified', 0, ['contextid' => $context->id]);
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $DB->set_field(preset_manager::TABLE, 'usermodified', 0, ['contextid' => $context->id, 'usermodified' => $userid]);
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['contextid'] = $userlist->get_context()->id;
        $DB->set_field_select(
            preset_manager::TABLE,
            'usermodified',
            0,
            "contextid = :contextid AND usermodified $insql",
            $params
        );
    }

    #[\Override]
    public static function export_user_preferences(int $userid): void {
        foreach (self::PREFERENCES as $name) {
            $value = get_user_preferences('qtype_mediatag_' . $name, null, $userid);
            if ($value === null) {
                continue;
            }
            $description = get_string('privacy:preference:' . $name, 'qtype_mediatag');
            $readable = self::transform_preference($name, (string)$value);
            writer::export_user_preference('qtype_mediatag', $name, $readable, $description);
        }
    }

    /**
     * Readable form of a stored preference.
     *
     * @param string $name Preference name without the component prefix.
     * @param string $value Stored value.
     * @return string
     */
    protected static function transform_preference(string $name, string $value): string {
        switch ($name) {
            case 'interactionmode':
                $key = 'mode_' . $value;
                break;
            case 'gradingmethod':
                $key = 'method_' . $value;
                break;
            case 'penalty':
            case 'tiouthreshold':
            case 'tagpartial':
            case 'fppenalty':
                return is_numeric($value) ? transform::percentage((float)$value) : $value;
            default:
                return $value;
        }
        return get_string_manager()->string_exists($key, 'qtype_mediatag') ? get_string($key, 'qtype_mediatag') : $value;
    }
}
