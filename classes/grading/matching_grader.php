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
 * Shared one-to-one matching of markers to targets plus the weighted composite formula.
 *
 * Subclasses only define how well one marker fits one target ({@see pair_score()}) and when
 * a stray marker falls on a distractor ({@see hits_distractor()}).
 *
 * The composite fraction is
 * clamp((sum(W_i * score_i * M_tag,i) - N_fp * P_fp * avg(W)) / sum(W), 0, 1).
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class matching_grader implements grader {
    /** @var float Scores at or above this count as full temporal credit (absorbs float rounding). */
    protected const FULL = 0.999;

    /**
     * Constructor.
     *
     * @param config $config Grading parameters.
     */
    public function __construct(
        /** @var config Grading parameters. */
        protected readonly config $config,
    ) {
    }

    /**
     * Temporal score of a marker against a target.
     *
     * @param span $target The target.
     * @param marker $marker The marker.
     * @return float 0 when the marker cannot match the target, otherwise the credit between 0 and 1.
     */
    abstract public function pair_score(span $target, marker $marker): float;

    /**
     * Whether a marker that matched no target falls on a distractor.
     *
     * @param span $distractor The distractor.
     * @param marker $marker The marker.
     * @return bool
     */
    abstract public function hits_distractor(span $distractor, marker $marker): bool;

    #[\Override]
    public function grade(array $targets, array $distractors, array $markers): result {
        [$targetoutcomes, $markeroutcomes] = $this->match($targets, $distractors, $markers);
        return new result($this->composite($targetoutcomes, $markeroutcomes), $targetoutcomes, $markeroutcomes);
    }

    /**
     * Tag multiplier for a marker on a target.
     *
     * @param span $target The target.
     * @param marker $marker The marker.
     * @return float 1 for a correct (or ungraded) tag, otherwise the configured partial credit.
     */
    public function tag_multiplier(span $target, marker $marker): float {
        return $this->tag_ok($target, $marker) ? 1.0 : $this->config->tagpartial;
    }

    /**
     * Whether the marker's tag satisfies the target.
     *
     * @param span $target The target.
     * @param marker $marker The marker.
     * @return bool
     */
    public function tag_ok(span $target, marker $marker): bool {
        if (!$this->config->usetags || $target->tag === 0) {
            return true;
        }
        return $target->tag === $marker->tag;
    }

    /**
     * Pair markers with targets one to one.
     *
     * Candidate pairs are taken greedily by tag-adjusted score, then by raw score, then by
     * time order. Greedy matching is optimal whenever candidate windows do not overlap, which is
     * the normal case for authored targets, and it keeps grading predictable for students:
     * the marker closest to a target always gets it.
     *
     * @param span[] $targets Targets keyed by number.
     * @param span[] $distractors Distractors keyed by number.
     * @param marker[] $markers Markers keyed by number.
     * @return array{0: target_outcome[], 1: marker_outcome[]}
     */
    protected function match(array $targets, array $distractors, array $markers): array {
        $pairs = $this->assign($this->candidates($targets, $markers));

        $targetoutcomes = [];
        foreach ($targets as $tno => $target) {
            $pair = $pairs['targets'][$tno] ?? null;
            $targetoutcomes[$tno] = $pair === null ? new target_outcome($target)
                : $this->target_outcome($target, $markers[$pair['mno']], $pair['score']);
        }

        $markeroutcomes = [];
        foreach ($markers as $mno => $marker) {
            $pair = $pairs['markers'][$mno] ?? null;
            $markeroutcomes[$mno] = $pair === null ? $this->unmatched_outcome($marker, $distractors)
                : $this->matched_outcome($targets[$pair['tno']], $marker, $pair['score']);
        }

        return [$targetoutcomes, $markeroutcomes];
    }

    /**
     * Every target and marker pair that could match, best first.
     *
     * @param span[] $targets Targets keyed by number.
     * @param marker[] $markers Markers keyed by number.
     * @return array[] Pairs with tno, mno, score and adjusted score.
     */
    protected function candidates(array $targets, array $markers): array {
        $candidates = [];
        foreach ($targets as $tno => $target) {
            foreach ($markers as $mno => $marker) {
                $score = $this->pair_score($target, $marker);
                if ($score > 0.0) {
                    $candidates[] = [
                        'tno' => $tno,
                        'mno' => $mno,
                        'score' => $score,
                        'adjusted' => $score * $this->tag_multiplier($target, $marker),
                    ];
                }
            }
        }
        usort($candidates, function (array $a, array $b): int {
            return [$b['adjusted'], $b['score'], $a['tno'], $a['mno']] <=> [$a['adjusted'], $a['score'], $b['tno'], $b['mno']];
        });
        return $candidates;
    }

    /**
     * Take candidate pairs in order while both sides are free.
     *
     * @param array[] $candidates Sorted candidate pairs.
     * @return array{targets: array<int, array>, markers: array<int, array>} Chosen pairs keyed by each side.
     */
    protected function assign(array $candidates): array {
        $chosen = ['targets' => [], 'markers' => []];
        foreach ($candidates as $candidate) {
            if (isset($chosen['targets'][$candidate['tno']]) || isset($chosen['markers'][$candidate['mno']])) {
                continue;
            }
            $chosen['targets'][$candidate['tno']] = $candidate;
            $chosen['markers'][$candidate['mno']] = $candidate;
        }
        return $chosen;
    }

    /**
     * Outcome of a target that was matched.
     *
     * @param span $target The target.
     * @param marker $marker The matched marker.
     * @param float $score Temporal score.
     * @return target_outcome
     */
    protected function target_outcome(span $target, marker $marker, float $score): target_outcome {
        return new target_outcome(
            $target,
            $marker->no,
            $score,
            $this->tag_ok($target, $marker),
            $this->tag_multiplier($target, $marker)
        );
    }

    /**
     * Outcome of a marker that matched a target.
     *
     * @param span $target The target.
     * @param marker $marker The marker.
     * @param float $score Temporal score.
     * @return marker_outcome
     */
    protected function matched_outcome(span $target, marker $marker, float $score): marker_outcome {
        $tagok = $this->tag_ok($target, $marker);
        $status = ($score >= self::FULL && $tagok) ? marker_outcome::STATUS_CORRECT : marker_outcome::STATUS_PARTIAL;
        return new marker_outcome($marker, $status, $target, null, $score, $tagok);
    }

    /**
     * Outcome of a marker that matched no target, noting the distractor it fell on.
     *
     * @param marker $marker The marker.
     * @param span[] $distractors Distractors.
     * @return marker_outcome
     */
    protected function unmatched_outcome(marker $marker, array $distractors): marker_outcome {
        foreach ($distractors as $distractor) {
            if ($this->hits_distractor($distractor, $marker)) {
                return new marker_outcome($marker, marker_outcome::STATUS_INCORRECT, null, $distractor);
            }
        }
        return new marker_outcome($marker, marker_outcome::STATUS_INCORRECT);
    }

    /**
     * Weighted composite fraction with the false-positive penalty.
     *
     * @param target_outcome[] $targets Target outcomes.
     * @param marker_outcome[] $markers Marker outcomes.
     * @return float Fraction between 0 and 1.
     */
    protected function composite(array $targets, array $markers): float {
        $totalweight = 0.0;
        $earned = 0.0;
        foreach ($targets as $outcome) {
            $totalweight += $outcome->target->weight;
            $earned += $outcome->target->weight * $outcome->credit();
        }
        if ($totalweight <= 0.0) {
            return 0.0;
        }
        $falsepositives = count(array_filter(
            $markers,
            fn(marker_outcome $m) => $m->status === marker_outcome::STATUS_INCORRECT
        ));
        $averageweight = $totalweight / count($targets);
        $penalty = $falsepositives * $this->config->fppenalty * $averageweight;
        return self::clamp(($earned - $penalty) / $totalweight);
    }

    /**
     * Clamp a value to the range 0 to 1.
     *
     * @param float $value Value.
     * @return float
     */
    public static function clamp(float $value): float {
        return max(0.0, min(1.0, $value));
    }
}
