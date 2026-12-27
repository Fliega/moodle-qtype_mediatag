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
 * Formatting and parsing of media timestamps (MM:SS.d, H:MM:SS.d or plain seconds).
 *
 * The JavaScript module qtype_mediatag/timeutil mirrors these rules.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class timeutil {
    /**
     * Format seconds as MM:SS.d, or H:MM:SS.d from one hour.
     *
     * @param float $seconds Time in seconds.
     * @return string
     */
    public static function format(float $seconds): string {
        $tenths = (int)round(max(0.0, $seconds) * 10);
        $hours = intdiv($tenths, 36000);
        $minutes = intdiv($tenths % 36000, 600);
        $secs = intdiv($tenths % 600, 10);
        $fraction = $tenths % 10;
        if ($hours > 0) {
            return sprintf('%d:%02d:%02d.%d', $hours, $minutes, $secs, $fraction);
        }
        return sprintf('%02d:%02d.%d', $minutes, $secs, $fraction);
    }

    /**
     * Format seconds for a field that is saved again: like format(), but with all stored digits.
     *
     * @param float $seconds Time in seconds.
     * @return string
     */
    public static function format_exact(float $seconds): string {
        $thousandths = (int)round(max(0.0, $seconds) * 1000);
        if ($thousandths % 100 === 0) {
            return self::format($seconds);
        }
        $whole = preg_replace('/\.0$/', '', self::format(intdiv($thousandths, 1000)));
        return $whole . rtrim(sprintf('.%03d', $thousandths % 1000), '0');
    }

    /**
     * Parse a timestamp typed by a person.
     *
     * Accepts plain seconds ("75.5", also with a decimal comma), MM:SS(.d) and H:MM:SS(.d).
     *
     * @param string $value Input.
     * @return float|null Seconds, or null when the input is not a timestamp.
     */
    public static function parse(string $value): ?float {
        $value = str_replace(',', '.', trim($value));
        if ($value === '') {
            return null;
        }
        if (preg_match('/^\d+(\.\d+)?$/', $value)) {
            return (float)$value;
        }
        if (preg_match('/^(?:(\d+):)?(\d{1,2}):(\d{1,2}(?:\.\d+)?)$/', $value, $m)) {
            $seconds = (float)$m[3];
            $minutes = (int)$m[2];
            if ($seconds >= 60 || ($m[1] !== '' && $minutes >= 60)) {
                return null;
            }
            return (int)($m[1] === '' ? 0 : $m[1]) * 3600 + $minutes * 60 + $seconds;
        }
        return null;
    }
}
