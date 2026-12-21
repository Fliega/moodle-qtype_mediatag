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

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\tiou_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\matching_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\result::class)]
/**
 * Tests for temporal IoU grading and the shared matching and composite formula.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\grading\tiou_grader
 * @covers     \qtype_mediatag\grading\matching_grader
 * @covers     \qtype_mediatag\grading\result
 */
final class tiou_grader_test extends \basic_testcase {
    /**
     * Grader with the given parameters.
     *
     * @param array $params Named config arguments.
     * @return tiou_grader
     */
    private static function grader(array $params = []): tiou_grader {
        return new tiou_grader(new config(...$params));
    }

    /**
     * Pair scores, with and without grace buffers.
     *
     * @param array $target Start, end and grace of the target.
     * @param array $marker Start and end of the marker.
     * @param float $tiou Expected grace-adjusted t-IoU.
     * @param float $score Expected proportional score with the default threshold.
     * @dataProvider pair_provider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('pair_provider')]
    public function test_pair_score(array $target, array $marker, float $tiou, float $score): void {
        $grader = self::grader();
        $span = new span(1, span::TYPE_TARGET, $target[0], $target[1], $target[2]);
        $mark = new marker(1, $marker[0], $marker[1]);
        $this->assertEqualsWithDelta($tiou, $grader->tiou($span, $mark), 1e-9);
        $this->assertEqualsWithDelta($score, $grader->pair_score($span, $mark), 1e-9);
    }

    /**
     * Data for {@see test_pair_score()}.
     *
     * @return array
     */
    public static function pair_provider(): array {
        return [
            'exact' => [[10, 20, 0], [10, 20], 1.0, 1.0],
            'late start and end within grace' => [[10, 20, 1], [10.8, 20.9], 1.0, 1.0],
            'early start within grace' => [[10, 20, 1.5], [8.5, 20], 1.0, 1.0],
            'partial overlap' => [[10, 20, 0], [12, 20], 0.8, 0.8],
            'grace snaps one boundary' => [[10, 20, 0.5], [10.4, 22.5], 10 / 12.5, 0.8],
            'sprawling marker' => [[10, 20, 1], [0, 30], 1 / 3, 0.0],
            'disjoint' => [[10, 20, 0], [25, 30], 0.0, 0.0],
            'point target hit within grace' => [[5, 5, 0.5], [5.3, 5.3], 1.0, 1.0],
        ];
    }

    /**
     * The threshold and the full-credit scoring.
     */
    public function test_threshold_and_scoring(): void {
        $target = new span(1, span::TYPE_TARGET, 10, 20);
        $marker = new marker(1, 12, 20);
        $this->assertSame(0.0, self::grader(['tiouthreshold' => 0.9])->pair_score($target, $marker));
        $this->assertSame(1.0, self::grader(['tiouscoring' => config::SCORING_FULL])->pair_score($target, $marker));
        $this->assertEqualsWithDelta(0.8, self::grader(['tiouthreshold' => 0.8])->pair_score($target, $marker), 1e-9);
    }

    /**
     * A stray marker counts as a distractor hit when half of it lies on the distractor.
     */
    public function test_hits_distractor(): void {
        $grader = self::grader();
        $distractor = new span(3, span::TYPE_DISTRACTOR, 40, 42, 0.5);
        $this->assertTrue($grader->hits_distractor($distractor, new marker(1, 40, 42)));
        $this->assertTrue($grader->hits_distractor($distractor, new marker(1, 38.5, 41)));
        $this->assertFalse($grader->hits_distractor($distractor, new marker(1, 30, 42)));
        $this->assertTrue($grader->hits_distractor($distractor, new marker(1, 42.4, 42.4)));
        $this->assertFalse($grader->hits_distractor($distractor, new marker(1, 43, 43)));
    }

    /**
     * Weights, tag multiplier and false-positive penalty make up the fraction.
     */
    public function test_composite(): void {
        $targets = [
            1 => new span(1, span::TYPE_TARGET, 10, 20, 0, 1, 1),
            2 => new span(2, span::TYPE_TARGET, 30, 35, 0, 2, 3),
        ];
        $distractors = [3 => new span(3, span::TYPE_DISTRACTOR, 50, 52)];
        $markers = [
            1 => new marker(1, 10, 20, 1),
            2 => new marker(2, 30, 35, 1),
            3 => new marker(3, 50, 52, 2),
        ];
        $result = self::grader()->grade($targets, $distractors, $markers);

        // Weighted credit 1 * 1 + 3 * 0.5, less one stray at 0.25 of the average weight 2, out of 4.
        $this->assertEqualsWithDelta(0.5, $result->fraction, 1e-9);
        $this->assertSame(1, $result->count_identified());
        $this->assertSame(1, $result->count_false_positives());
        $this->assertSame(marker_outcome::STATUS_CORRECT, $result->markers[1]->status);
        $this->assertSame(marker_outcome::STATUS_PARTIAL, $result->markers[2]->status);
        $this->assertFalse($result->markers[2]->tagok);
        $this->assertSame(marker_outcome::STATUS_INCORRECT, $result->markers[3]->status);
        $this->assertSame($distractors[3], $result->markers[3]->distractor);
        $this->assertSame(1, $result->targets[1]->markerno);
        $this->assertEqualsWithDelta(0.5, $result->targets[2]->credit(), 1e-9);
    }

    /**
     * Each target takes one marker; the best fit wins and the rest are false positives.
     */
    public function test_one_to_one_matching(): void {
        $targets = [1 => new span(1, span::TYPE_TARGET, 10, 20, 0, 1)];
        $markers = [1 => new marker(1, 10, 20, 1), 2 => new marker(2, 11, 20, 1)];
        $result = self::grader()->grade($targets, [], $markers);
        $this->assertSame(1, $result->targets[1]->markerno);
        $this->assertSame(marker_outcome::STATUS_INCORRECT, $result->markers[2]->status);
        $this->assertEqualsWithDelta(0.75, $result->fraction, 1e-9);
    }

    /**
     * A slightly worse placement with the right tag beats a perfect one with the wrong tag.
     */
    public function test_matching_prefers_right_tag(): void {
        $targets = [1 => new span(1, span::TYPE_TARGET, 10, 20, 0, 1)];
        $markers = [1 => new marker(1, 10, 20, 2), 2 => new marker(2, 11, 20, 1)];
        $result = self::grader()->grade($targets, [], $markers);
        $this->assertSame(2, $result->targets[1]->markerno);
        $this->assertTrue($result->targets[1]->tagok);
        $this->assertEqualsWithDelta(0.65, $result->fraction, 1e-9);
    }

    /**
     * Tags are ignored when they are not graded, or when the target accepts any tag.
     */
    public function test_tags_not_graded(): void {
        $target = new span(1, span::TYPE_TARGET, 10, 20, 0, 1);
        $marker = new marker(1, 10, 20, 2);
        $this->assertSame(1.0, self::grader(['usetags' => false])->tag_multiplier($target, $marker));
        $this->assertSame(0.5, self::grader()->tag_multiplier($target, $marker));
        $this->assertSame(0.3, self::grader(['tagpartial' => 0.3])->tag_multiplier($target, $marker));
        $this->assertTrue(self::grader()->tag_ok(new span(1, span::TYPE_TARGET, 10, 20), $marker));
    }

    /**
     * The fraction stays between 0 and 1, and is 0 without targets.
     */
    public function test_bounds(): void {
        $targets = [1 => new span(1, span::TYPE_TARGET, 10, 20)];
        $markers = [];
        for ($i = 1; $i <= 6; $i++) {
            $markers[$i] = new marker($i, 30 + $i * 3, 31 + $i * 3);
        }
        $this->assertSame(0.0, self::grader()->grade($targets, [], $markers)->fraction);
        $this->assertSame(0.0, self::grader()->grade([], [], [1 => new marker(1, 1, 2)])->fraction);
        $this->assertSame(0.0, self::grader()->grade($targets, [], [])->fraction);
        $this->assertSame(1.0, matching_grader::clamp(1.5));
        $this->assertSame(0.0, matching_grader::clamp(-0.5));
    }
}
