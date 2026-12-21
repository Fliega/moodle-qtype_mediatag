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

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\kofn_grader::class)]
/**
 * Tests for K of N mastery grading.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\grading\kofn_grader
 */
final class kofn_grader_test extends \basic_testcase {
    /**
     * Three range targets, the first with tag 1.
     *
     * @return span[]
     */
    private static function targets(): array {
        return [
            1 => new span(1, span::TYPE_TARGET, 3, 6, 0, 1),
            2 => new span(2, span::TYPE_TARGET, 13, 16),
            3 => new span(3, span::TYPE_TARGET, 23, 26),
        ];
    }

    /**
     * Credit is identified / K, capped at full marks, less the false-positive share.
     *
     * @param array[] $markers Start, end and tag of each marker.
     * @param float $expected Expected fraction with K = 2.
     * @dataProvider grade_provider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('grade_provider')]
    public function test_grade(array $markers, float $expected): void {
        $grader = new kofn_grader(new config(config::MODE_RANGE_TAG, config::METHOD_KOFN, kofnrequired: 2));
        $list = [];
        foreach ($markers as $i => [$start, $end, $tag]) {
            $list[$i + 1] = new marker($i + 1, $start, $end, $tag);
        }
        $this->assertEqualsWithDelta($expected, $grader->grade(self::targets(), [], $list)->fraction, 1e-9);
    }

    /**
     * Data for {@see test_grade()}.
     *
     * @return array
     */
    public static function grade_provider(): array {
        return [
            'none' => [[], 0.0],
            'one of two' => [[[13, 16, 0]], 0.5],
            'two of two' => [[[13, 16, 0], [23, 26, 0]], 1.0],
            'three is still full marks' => [[[3, 6, 1], [13, 16, 0], [23, 26, 0]], 1.0],
            'wrong tag does not count' => [[[3, 6, 2], [13, 16, 0]], 0.5],
            'false positive' => [[[13, 16, 0], [23, 26, 0], [40, 45, 0]], 0.875],
        ];
    }

    /**
     * K is limited to the number of targets; 0 means all of them.
     */
    public function test_required(): void {
        $this->assertSame(3, (new kofn_grader(new config(kofnrequired: 0)))->required(3));
        $this->assertSame(3, (new kofn_grader(new config(kofnrequired: 7)))->required(3));
        $this->assertSame(2, (new kofn_grader(new config(kofnrequired: 2)))->required(3));
        $this->assertSame(1, (new kofn_grader(new config(kofnrequired: 0)))->required(0));
    }

    /**
     * Point questions match by proximity; no targets gives no marks.
     */
    public function test_point_mode_and_no_targets(): void {
        $grader = new kofn_grader(new config(config::MODE_POINT, config::METHOD_KOFN, strictwindow: 1, maxwindow: 3));
        $targets = [1 => new span(1, span::TYPE_TARGET, 10, 10), 2 => new span(2, span::TYPE_TARGET, 20, 20)];
        $this->assertSame(0.5, $grader->grade($targets, [], [1 => new marker(1, 10.5, 10.5)])->fraction);
        $this->assertSame(0.0, $grader->grade([], [], [1 => new marker(1, 10.5, 10.5)])->fraction);
    }
}
