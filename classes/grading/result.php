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
 * Result of grading one response: the fraction plus the per-target and per-marker details.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class result {
    /**
     * Constructor.
     *
     * @param float $fraction Fraction between 0 and 1.
     * @param target_outcome[] $targets Outcomes keyed by target number.
     * @param marker_outcome[] $markers Outcomes keyed by marker number.
     */
    public function __construct(
        /** @var float Fraction between 0 and 1. */
        public readonly float $fraction,
        /** @var target_outcome[] Outcomes keyed by target number. */
        public readonly array $targets,
        /** @var marker_outcome[] Outcomes keyed by marker number. */
        public readonly array $markers,
    ) {
    }

    /**
     * Number of targets identified with the right tag.
     *
     * @return int
     */
    public function count_identified(): int {
        return count(array_filter($this->targets, fn(target_outcome $t) => $t->is_identified()));
    }

    /**
     * Number of markers that matched no target.
     *
     * @return int
     */
    public function count_false_positives(): int {
        return count(array_filter(
            $this->markers,
            fn(marker_outcome $m) => $m->status === marker_outcome::STATUS_INCORRECT
        ));
    }

    /**
     * Copy of this result with another fraction.
     *
     * @param float $fraction New fraction.
     * @return self
     */
    public function with_fraction(float $fraction): self {
        return new self($fraction, $this->targets, $this->markers);
    }
}
