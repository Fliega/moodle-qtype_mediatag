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
 * Mastery threshold: full marks once K of the N targets are identified.
 *
 * Matching uses t-IoU for ranges and proximity for points. A target counts as identified when
 * a marker matches it (above the t-IoU threshold, or inside the proximity window) with the
 * right tag. Below K, credit is proportional: identified / K. Each unmatched marker costs the
 * configured false-positive share of one event.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class kofn_grader implements grader {
    /** @var matching_grader Grader used for matching. */
    protected readonly matching_grader $matcher;

    /**
     * Constructor.
     *
     * @param config $config Grading parameters.
     */
    public function __construct(
        /** @var config Grading parameters. */
        protected readonly config $config,
    ) {
        $this->matcher = $config->is_point_mode() ? new proximity_grader($config) : new tiou_grader($config);
    }

    #[\Override]
    public function grade(array $targets, array $distractors, array $markers): result {
        $matched = $this->matcher->grade($targets, $distractors, $markers);
        if (!$targets) {
            return $matched->with_fraction(0.0);
        }
        $required = $this->required(count($targets));
        $identified = min($required, $matched->count_identified());
        $penalty = $matched->count_false_positives() * $this->config->fppenalty;
        return $matched->with_fraction(matching_grader::clamp(($identified - $penalty) / $required));
    }

    /**
     * Number of targets needed for full marks, limited to the number of targets.
     *
     * @param int $numtargets Number of targets.
     * @return int
     */
    public function required(int $numtargets): int {
        if ($this->config->kofnrequired <= 0) {
            return max(1, $numtargets);
        }
        return max(1, min($this->config->kofnrequired, $numtargets));
    }
}
