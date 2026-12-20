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
 * Grading parameters of one question.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class config {
    /** @var string Range marking with a tag per range. */
    public const MODE_RANGE_TAG = 'range_tag';

    /** @var string Point events with optional tags. */
    public const MODE_POINT = 'point_spot';

    /** @var string Range marking without tags. */
    public const MODE_RANGE_NOTAGS = 'range_notags';

    /** @var string Range marking with a tag and a written observation. */
    public const MODE_RANGE_CRITIQUE = 'range_critique';

    /** @var string Temporal intersection over union. */
    public const METHOD_TIOU = 't_iou';

    /** @var string Point proximity with linear decay. */
    public const METHOD_PROXIMITY = 'proximity';

    /** @var string K of N mastery threshold. */
    public const METHOD_KOFN = 'k_of_n';

    /** @var string Automatic placement score plus manual critique grading. */
    public const METHOD_HYBRID = 'hybrid';

    /** @var string t-IoU credit proportional to the overlap. */
    public const SCORING_PROPORTIONAL = 'proportional';

    /** @var string t-IoU full credit once the threshold is reached. */
    public const SCORING_FULL = 'full';

    /**
     * Constructor.
     *
     * @param string $mode Interaction mode (MODE_ constant).
     * @param string $method Grading method (METHOD_ constant).
     * @param float $tiouthreshold Minimum t-IoU for a range to count as a match (0 < x <= 1).
     * @param string $tiouscoring SCORING_ constant.
     * @param float $strictwindow Full-credit window for point events, in seconds.
     * @param float $maxwindow Window after which a point earns nothing, in seconds.
     * @param int $kofnrequired Number of targets needed for full marks with K of N grading.
     * @param float $tagpartial Credit multiplier for a correct placement with a wrong or missing tag.
     * @param float $fppenalty Penalty per unmatched marker, as a share of the average target weight.
     * @param bool $usetags Whether tags take part in grading.
     */
    public function __construct(
        /** @var string Interaction mode. */
        public readonly string $mode = self::MODE_RANGE_TAG,
        /** @var string Grading method. */
        public readonly string $method = self::METHOD_TIOU,
        /** @var float Minimum t-IoU. */
        public readonly float $tiouthreshold = 0.5,
        /** @var string t-IoU scoring. */
        public readonly string $tiouscoring = self::SCORING_PROPORTIONAL,
        /** @var float Strict window in seconds. */
        public readonly float $strictwindow = 1.0,
        /** @var float Maximum window in seconds. */
        public readonly float $maxwindow = 3.0,
        /** @var int Targets required for K of N. */
        public readonly int $kofnrequired = 0,
        /** @var float Tag partial credit multiplier. */
        public readonly float $tagpartial = 0.5,
        /** @var float False-positive penalty. */
        public readonly float $fppenalty = 0.25,
        /** @var bool Whether tags are graded. */
        public readonly bool $usetags = true,
    ) {
    }

    /**
     * Whether the interaction mode places points rather than ranges.
     *
     * @return bool
     */
    public function is_point_mode(): bool {
        return $this->mode === self::MODE_POINT;
    }

    /**
     * All interaction modes.
     *
     * @return string[]
     */
    public static function modes(): array {
        return [self::MODE_RANGE_TAG, self::MODE_POINT, self::MODE_RANGE_NOTAGS, self::MODE_RANGE_CRITIQUE];
    }

    /**
     * Grading methods that make sense for an interaction mode.
     *
     * @param string $mode MODE_ constant.
     * @return string[]
     */
    public static function methods_for_mode(string $mode): array {
        return match ($mode) {
            self::MODE_POINT => [self::METHOD_PROXIMITY, self::METHOD_KOFN],
            self::MODE_RANGE_CRITIQUE => [self::METHOD_TIOU, self::METHOD_KOFN, self::METHOD_HYBRID],
            default => [self::METHOD_TIOU, self::METHOD_KOFN],
        };
    }

    /**
     * All grading methods.
     *
     * @return string[]
     */
    public static function methods(): array {
        return [self::METHOD_TIOU, self::METHOD_PROXIMITY, self::METHOD_KOFN, self::METHOD_HYBRID];
    }

    /**
     * Whether students choose tags in this mode.
     *
     * @param string $mode MODE_ constant.
     * @return bool
     */
    public static function mode_uses_tags(string $mode): bool {
        return $mode !== self::MODE_RANGE_NOTAGS;
    }

    /**
     * Whether a tag is required on every marker in this mode.
     *
     * Point spotting treats tags as optional classification.
     *
     * @param string $mode MODE_ constant.
     * @return bool
     */
    public static function mode_requires_tags(string $mode): bool {
        return $mode === self::MODE_RANGE_TAG || $mode === self::MODE_RANGE_CRITIQUE;
    }
}
