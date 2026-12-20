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
 * Point proximity with linear decay, for instantaneous events.
 *
 * A pin within the strict window of the event earns full credit; between the strict and the
 * maximum window the credit falls linearly to zero. A target's own grace buffer widens both
 * windows for events that are hard to pin down.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class proximity_grader extends matching_grader {
    #[\Override]
    public function pair_score(span $target, marker $marker): float {
        $strict = $this->config->strictwindow + $target->grace;
        $max = max($strict, $this->config->maxwindow + $target->grace);
        $distance = $this->distance($target, $marker);
        if ($distance <= $strict + 1e-6) {
            return 1.0;
        }
        if ($distance >= $max) {
            return 0.0;
        }
        return 1.0 - ($distance - $strict) / ($max - $strict);
    }

    #[\Override]
    public function hits_distractor(span $distractor, marker $marker): bool {
        $margin = $distractor->grace + ($distractor->length() > 0.0 ? 0.0 : $this->config->strictwindow);
        return $marker->start >= $distractor->start - $margin - 1e-6 && $marker->start <= $distractor->end + $margin + 1e-6;
    }

    /**
     * Distance from a pin to the event. A target with a duration counts as hit anywhere inside it.
     *
     * @param span $target The target.
     * @param marker $marker The marker (its start is the pin).
     * @return float Distance in seconds.
     */
    protected function distance(span $target, marker $marker): float {
        $pin = $marker->start;
        if ($pin < $target->start) {
            return $target->start - $pin;
        }
        if ($pin > $target->end) {
            return $pin - $target->end;
        }
        return 0.0;
    }
}
