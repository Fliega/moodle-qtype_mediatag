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

namespace qtype_mediatag\grading;

/**
 * One annotation placed by a student: a time range or a point, an optional tag and an optional note.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class marker {
    /**
     * Constructor.
     *
     * @param int $no 1-based position of the marker in the response, ordered by start time.
     * @param float $start Start time in seconds.
     * @param float $end End time in seconds (equal to $start for points).
     * @param int $tag Chosen tag number, or 0 when no tag was chosen.
     * @param string $note Plain-text observation written by the student.
     */
    public function __construct(
        /** @var int 1-based position of the marker. */
        public readonly int $no,
        /** @var float Start time in seconds. */
        public readonly float $start,
        /** @var float End time in seconds. */
        public readonly float $end,
        /** @var int Chosen tag number or 0. */
        public readonly int $tag = 0,
        /** @var string Student note. */
        public readonly string $note = '',
    ) {
    }

    /**
     * Length of the marker in seconds.
     *
     * @return float
     */
    public function length(): float {
        return max(0.0, $this->end - $this->start);
    }

    /**
     * Array form used in the stored response.
     *
     * @return array{start: float, end: float, tag: int, note: string}
     */
    public function to_array(): array {
        return [
            'start' => round($this->start, 2),
            'end' => round($this->end, 2),
            'tag' => $this->tag,
            'note' => $this->note,
        ];
    }
}
