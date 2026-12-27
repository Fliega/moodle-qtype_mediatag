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

/**
 * Formatting and parsing of media timestamps. Mirrors the PHP class qtype_mediatag\local\timeutil.
 *
 * @module     qtype_mediatag/timeutil
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {Number} Shortest range in seconds. */
export const MINLENGTH = 0.1;

/**
 * Limit a number to a range.
 *
 * @param {Number} value Value.
 * @param {Number} min Smallest result.
 * @param {Number} max Largest result.
 * @returns {Number}
 */
export const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

/**
 * Round to tenths of a second, the resolution of the markers.
 *
 * @param {Number} seconds Time.
 * @returns {Number}
 */
export const tenth = (seconds) => Math.round(seconds * 10) / 10;

/**
 * Format seconds as MM:SS.d, or H:MM:SS.d from one hour.
 *
 * @param {Number} seconds Time.
 * @returns {String}
 */
export const format = (seconds) => {
    const tenths = Math.round(Math.max(0, seconds) * 10);
    const hours = Math.floor(tenths / 36000);
    const minutes = String(Math.floor((tenths % 36000) / 600)).padStart(2, '0');
    const rest = String(Math.floor((tenths % 600) / 10)).padStart(2, '0') + '.' + (tenths % 10);
    return (hours > 0 ? hours + ':' : '') + minutes + ':' + rest;
};

/**
 * Parse a timestamp typed by a person: plain seconds, MM:SS(.d) or H:MM:SS(.d).
 *
 * @param {String} value Input.
 * @returns {Number|null} Seconds, or null when the input is not a timestamp.
 */
export const parse = (value) => {
    value = String(value).trim().replace(/,/g, '.');
    if (/^\d+(\.\d+)?$/.test(value)) {
        return parseFloat(value);
    }
    const match = value.match(/^(?:(\d+):)?(\d{1,2}):(\d{1,2}(?:\.\d+)?)$/);
    if (!match) {
        return null;
    }
    const minutes = parseInt(match[2], 10);
    const seconds = parseFloat(match[3]);
    if (seconds >= 60 || (match[1] !== undefined && minutes >= 60)) {
        return null;
    }
    return parseInt(match[1] || '0', 10) * 3600 + minutes * 60 + seconds;
};
