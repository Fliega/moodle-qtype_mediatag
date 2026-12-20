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
 * Contract for temporal grading strategies.
 *
 * Graders are pure: they read no database and keep no state between calls, so the
 * question engine can regrade thousands of attempts without side effects.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface grader {
    /**
     * Grade a set of markers against the teacher's spans.
     *
     * @param span[] $targets Target spans keyed by span number.
     * @param span[] $distractors Distractor spans keyed by span number.
     * @param marker[] $markers Student markers keyed by marker number, ordered by start time.
     * @return result
     */
    public function grade(array $targets, array $distractors, array $markers): result;
}
