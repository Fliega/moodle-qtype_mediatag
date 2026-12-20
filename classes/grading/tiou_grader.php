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
 * Temporal intersection over union with reaction-time grace buffers.
 *
 * Grace credit: a marker boundary that lies within the target's grace buffer of the matching
 * target boundary is treated as exact. A marker that starts up to g seconds late and ends up to
 * g seconds late therefore scores 1.0, while a marker that sprawls far beyond the target is
 * still measured by plain IoU and falls below the threshold.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tiou_grader extends matching_grader {
    /**
     * Grace-adjusted temporal IoU of a marker and a target, without threshold.
     *
     * @param span $target The target.
     * @param marker $marker The marker.
     * @return float Value between 0 and 1.
     */
    public function tiou(span $target, marker $marker): float {
        $start = $marker->start;
        $end = $marker->end;
        // Small epsilon so a boundary placed exactly on the grace limit (0.1 s steps) is not lost to rounding.
        $grace = $target->grace + 1e-6;
        if (abs($start - $target->start) <= $grace) {
            $start = $target->start;
        }
        if (abs($end - $target->end) <= $grace) {
            $end = $target->end;
        }
        if ($end < $start) {
            return 0.0;
        }
        $union = max($end, $target->end) - min($start, $target->start);
        if ($union <= 0.0) {
            // Both are points at the same instant after snapping.
            return 1.0;
        }
        $intersection = max(0.0, min($end, $target->end) - max($start, $target->start));
        return $intersection / $union;
    }

    #[\Override]
    public function pair_score(span $target, marker $marker): float {
        $tiou = $this->tiou($target, $marker);
        if ($tiou + 1e-9 < $this->config->tiouthreshold || $tiou <= 0.0) {
            return 0.0;
        }
        if ($this->config->tiouscoring === config::SCORING_FULL) {
            return 1.0;
        }
        return $tiou >= self::FULL ? 1.0 : $tiou;
    }

    #[\Override]
    public function hits_distractor(span $distractor, marker $marker): bool {
        $start = max(0.0, $distractor->start - $distractor->grace);
        $end = $distractor->end + $distractor->grace;
        if ($marker->length() <= 0.0) {
            return $marker->start >= $start && $marker->start <= $end;
        }
        $overlap = max(0.0, min($marker->end, $end) - max($marker->start, $start));
        // Most of the marker lies on the distractor: the student flagged the look-alike event.
        return $overlap / $marker->length() >= 0.5;
    }
}
