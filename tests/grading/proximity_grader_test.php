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

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\proximity_grader::class)]
/**
 * Tests for point proximity grading.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\grading\proximity_grader
 */
final class proximity_grader_test extends \basic_testcase {
    /**
     * Credit is full inside the strict window and falls linearly to the maximum window.
     *
     * @param array $target Start, end and grace of the target.
     * @param float $pin Time of the pin.
     * @param float $expected Expected score.
     * @dataProvider pair_provider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('pair_provider')]
    public function test_pair_score(array $target, float $pin, float $expected): void {
        $grader = new proximity_grader(new config(config::MODE_POINT, config::METHOD_PROXIMITY, strictwindow: 1, maxwindow: 3));
        $span = new span(1, span::TYPE_TARGET, $target[0], $target[1], $target[2]);
        $this->assertEqualsWithDelta($expected, $grader->pair_score($span, new marker(1, $pin, $pin)), 1e-9);
    }

    /**
     * Data for {@see test_pair_score()}.
     *
     * @return array
     */
    public static function pair_provider(): array {
        return [
            'on the event' => [[10, 10, 0], 10, 1.0],
            'inside the strict window' => [[10, 10, 0], 9, 1.0],
            'half way down' => [[10, 10, 0], 12, 0.5],
            'at the maximum window' => [[10, 10, 0], 13, 0.0],
            'far away' => [[10, 10, 0], 30, 0.0],
            'grace widens both windows' => [[10, 10, 0.5], 12, 0.75],
            'inside an event with a duration' => [[10, 12, 0], 11, 1.0],
            'after an event with a duration' => [[10, 12, 0], 14, 0.5],
        ];
    }

    /**
     * A maximum window narrower than the strict one acts as a hard cut-off.
     */
    public function test_narrow_maximum_window(): void {
        $grader = new proximity_grader(new config(config::MODE_POINT, config::METHOD_PROXIMITY, strictwindow: 2, maxwindow: 1));
        $span = new span(1, span::TYPE_TARGET, 10, 10);
        $this->assertSame(1.0, $grader->pair_score($span, new marker(1, 12, 12)));
        $this->assertSame(0.0, $grader->pair_score($span, new marker(1, 12.5, 12.5)));
    }

    /**
     * Pins near a point distractor, or inside a range distractor, hit it.
     */
    public function test_hits_distractor(): void {
        $grader = new proximity_grader(new config(config::MODE_POINT, config::METHOD_PROXIMITY, strictwindow: 1, maxwindow: 3));
        $point = new span(2, span::TYPE_DISTRACTOR, 40, 40);
        $this->assertTrue($grader->hits_distractor($point, new marker(1, 40.9, 40.9)));
        $this->assertFalse($grader->hits_distractor($point, new marker(1, 41.5, 41.5)));
        $range = new span(3, span::TYPE_DISTRACTOR, 50, 52, 0.25);
        $this->assertTrue($grader->hits_distractor($range, new marker(1, 52.2, 52.2)));
        $this->assertFalse($grader->hits_distractor($range, new marker(1, 52.5, 52.5)));
    }

    /**
     * Grading pins against two events.
     */
    public function test_grade(): void {
        $grader = new proximity_grader(new config(config::MODE_POINT, config::METHOD_PROXIMITY, strictwindow: 1, maxwindow: 3));
        $targets = [1 => new span(1, span::TYPE_TARGET, 10, 10, 0, 1), 2 => new span(2, span::TYPE_TARGET, 20, 20, 0, 2)];
        $result = $grader->grade($targets, [], [1 => new marker(1, 10.5, 10.5, 1), 2 => new marker(2, 22, 22, 2)]);
        $this->assertEqualsWithDelta(0.75, $result->fraction, 1e-9);
        $this->assertSame(marker_outcome::STATUS_CORRECT, $result->markers[1]->status);
        $this->assertSame(marker_outcome::STATUS_PARTIAL, $result->markers[2]->status);
        $this->assertSame(2, $result->count_identified());
    }
}
