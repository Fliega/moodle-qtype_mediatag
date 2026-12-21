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

namespace qtype_mediatag\local;

/**
 * Who to record as the author of a change.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class actor {
    /**
     * Id of the person making a change, or 0 for automatic changes.
     *
     * CLI scripts and cron run as the admin account; recording that id would attribute
     * automatic changes to a person. PHPUnit also runs as CLI but needs real ids.
     *
     * @return int
     */
    public static function id(): int {
        global $USER;
        $cli = CLI_SCRIPT && !(defined('PHPUNIT_TEST') && PHPUNIT_TEST);
        return (isloggedin() && !isguestuser() && !$cli) ? (int)$USER->id : 0;
    }

    /**
     * Whether the current change is automatic.
     *
     * @return bool
     */
    public static function is_automatic(): bool {
        return self::id() === 0;
    }
}
