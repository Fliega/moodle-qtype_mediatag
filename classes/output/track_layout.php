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

namespace qtype_mediatag\output;

/**
 * Places time ranges on a track: position in percent, and extra rows where ranges overlap.
 *
 * The JavaScript module qtype_mediatag/timeline uses the same rules for the live timeline.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class track_layout {
    /**
     * Lay out ranges.
     *
     * @param array $ranges Lists of start and end in seconds, in any order; keys are kept.
     * @param float $duration Media length in seconds, 0 when unknown.
     * @return array{rows: int, items: array<int|string, array{left: string, width: string, row: int}>}
     */
    public static function place(array $ranges, float $duration): array {
        foreach ($ranges as [, $end]) {
            $duration = max($duration, $end);
        }
        $duration = max($duration, 0.1);
        uasort($ranges, fn(array $a, array $b): int => $a <=> $b);

        $rowends = [];
        $items = [];
        foreach ($ranges as $key => [$start, $end]) {
            $row = 0;
            while (isset($rowends[$row]) && $rowends[$row] > $start) {
                $row++;
            }
            // Very short ranges are drawn with a minimum width, so keep their neighbours clear of them.
            $rowends[$row] = max($end, $start + $duration * 0.025);
            $items[$key] = [
                'left' => self::percent($start / $duration),
                'width' => self::percent(($end - $start) / $duration),
                'row' => $row,
            ];
        }
        return ['rows' => max(1, count($rowends)), 'items' => $items];
    }

    /**
     * CSS percentage, independent of the locale.
     *
     * @param float $fraction Fraction.
     * @return string
     */
    private static function percent(float $fraction): string {
        return number_format($fraction * 100, 3, '.', '') . '%';
    }
}
