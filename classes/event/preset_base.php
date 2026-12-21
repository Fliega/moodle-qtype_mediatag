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

namespace qtype_mediatag\event;

use core\context;
use qtype_mediatag\local\actor;

/**
 * Shared behaviour of the tag preset events.
 *
 * Presets are site or category data and are not part of course backups, so their ids are never
 * mapped on restore. The preset name is free text and is therefore not stored in the event.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class preset_base extends \core\event\base {
    /**
     * Create the event for a preset record.
     *
     * Automatic changes (CLI scripts, scheduled tasks) are logged with user id 0.
     *
     * @param \stdClass $preset Preset record as stored.
     * @param context $context System or category context of the preset.
     * @return static
     */
    public static function create_from_preset(\stdClass $preset, context $context): static {
        $automatic = actor::is_automatic();
        $data = [
            'objectid' => (int)$preset->id,
            'context' => $context,
            'other' => ['automatic' => $automatic],
        ];
        if ($automatic) {
            $data['userid'] = 0;
        }
        /** @var static $event */
        $event = static::create($data);
        $event->add_record_snapshot('qtype_mediatag_presets', $preset);
        return $event;
    }

    #[\Override]
    protected function init() {
        $this->data['objecttable'] = 'qtype_mediatag_presets';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/question/type/mediatag/presets.php', ['contextid' => $this->contextid]);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (empty($this->objectid)) {
            throw new \coding_exception('The objectid must be set.');
        }
        if (!isset($this->other['automatic'])) {
            throw new \coding_exception('The \'automatic\' value must be set in other.');
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'qtype_mediatag_presets', 'restore' => self::NOT_MAPPED];
    }

    #[\Override]
    public static function get_other_mapping() {
        // The only other value is a flag, not an id.
        return false;
    }

    /**
     * Who made the change, for descriptions.
     *
     * @return string
     */
    protected function actor_description(): string {
        return $this->userid ? "The user with id '{$this->userid}'" : 'An automatic process';
    }
}
