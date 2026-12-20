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
 * How one target was answered.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class target_outcome {
    /**
     * Constructor.
     *
     * @param span $target The target.
     * @param int|null $markerno Number of the matched marker, or null when the target was missed.
     * @param float $score Temporal score of the match (0 to 1).
     * @param bool $tagok Whether the tag matched (always true when tags are not graded).
     * @param float $multiplier Tag multiplier applied to the score.
     */
    public function __construct(
        /** @var span The target. */
        public readonly span $target,
        /** @var int|null Matched marker number. */
        public readonly ?int $markerno = null,
        /** @var float Temporal score. */
        public readonly float $score = 0.0,
        /** @var bool Whether the tag matched. */
        public readonly bool $tagok = false,
        /** @var float Tag multiplier. */
        public readonly float $multiplier = 0.0,
    ) {
    }

    /**
     * Whether a marker was matched to this target.
     *
     * @return bool
     */
    public function is_matched(): bool {
        return $this->markerno !== null;
    }

    /**
     * Whether the target counts as identified: matched with the right tag.
     *
     * @return bool
     */
    public function is_identified(): bool {
        return $this->markerno !== null && $this->tagok;
    }

    /**
     * Credit earned before weighting.
     *
     * @return float
     */
    public function credit(): float {
        return $this->markerno === null ? 0.0 : $this->score * $this->multiplier;
    }
}
