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
 * Automatic part of the hybrid strategy.
 *
 * Placement and tags are scored with t-IoU. The question routes the attempt to manual grading,
 * where the teacher sees this automatic score scaled by the automatic share and adds the mark
 * for the written observations.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hybrid_grader extends tiou_grader {
    /**
     * Suggested fraction of the whole question for the automatic part.
     *
     * @param result $result Result of {@see grade()}.
     * @param float $autoweight Share of the question awarded for placement and tags (0 to 1).
     * @return float
     */
    public static function suggested_fraction(result $result, float $autoweight): float {
        return matching_grader::clamp($result->fraction * matching_grader::clamp($autoweight));
    }
}
