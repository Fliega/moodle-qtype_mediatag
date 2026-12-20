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
 * How one student marker was judged.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class marker_outcome {
    /** @var string Matched a target with full temporal credit and the right tag. */
    public const STATUS_CORRECT = 'correct';

    /** @var string Matched a target, but with partial overlap or the wrong tag. */
    public const STATUS_PARTIAL = 'partial';

    /** @var string Matched no target. */
    public const STATUS_INCORRECT = 'incorrect';

    /**
     * Constructor.
     *
     * @param marker $marker The marker.
     * @param string $status One of the STATUS_ constants.
     * @param span|null $target The matched target, if any.
     * @param span|null $distractor The distractor the marker fell on, if any.
     * @param float $score Temporal score of the match.
     * @param bool $tagok Whether the tag matched.
     */
    public function __construct(
        /** @var marker The marker. */
        public readonly marker $marker,
        /** @var string Status. */
        public readonly string $status,
        /** @var span|null Matched target. */
        public readonly ?span $target = null,
        /** @var span|null Distractor hit. */
        public readonly ?span $distractor = null,
        /** @var float Temporal score. */
        public readonly float $score = 0.0,
        /** @var bool Whether the tag matched. */
        public readonly bool $tagok = false,
    ) {
    }
}
