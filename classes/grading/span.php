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
 * A teacher-defined time span: either a target the student must find or a distractor.
 *
 * Point events are spans whose start and end are equal.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class span {
    /** @var string Span type for events the student must identify. */
    public const TYPE_TARGET = 'target';

    /** @var string Span type for look-alike events that earn nothing and carry feedback. */
    public const TYPE_DISTRACTOR = 'distractor';

    /**
     * Constructor.
     *
     * @param int $no 1-based number of the span within its question, stable across versions of the same data.
     * @param string $type One of the TYPE_ constants.
     * @param float $start Start time in seconds.
     * @param float $end End time in seconds (equal to $start for point events).
     * @param float $grace Reaction-time grace buffer in seconds applied to both boundaries.
     * @param int $tag Expected tag number (1-based), or 0 when any tag is accepted.
     * @param float $weight Relative weight of this target in the final grade.
     * @param string $feedback Plain-text feedback shown in review.
     */
    public function __construct(
        /** @var int 1-based span number. */
        public readonly int $no,
        /** @var string Span type. */
        public readonly string $type,
        /** @var float Start time in seconds. */
        public readonly float $start,
        /** @var float End time in seconds. */
        public readonly float $end,
        /** @var float Grace buffer in seconds. */
        public readonly float $grace = 0.0,
        /** @var int Expected tag number or 0. */
        public readonly int $tag = 0,
        /** @var float Weight of the target. */
        public readonly float $weight = 1.0,
        /** @var string Plain-text feedback. */
        public readonly string $feedback = '',
    ) {
    }

    /**
     * Length of the span in seconds.
     *
     * @return float
     */
    public function length(): float {
        return max(0.0, $this->end - $this->start);
    }

    /**
     * Whether this span is a target.
     *
     * @return bool
     */
    public function is_target(): bool {
        return $this->type === self::TYPE_TARGET;
    }
}
