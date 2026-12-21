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

namespace qtype_mediatag\output;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\output\track_layout::class)]
/**
 * Tests for the placement of ranges on a track.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\output\track_layout
 */
final class track_layout_test extends \basic_testcase {
    /**
     * Ranges get percentages, and overlapping ranges get their own row.
     */
    public function test_place(): void {
        $layout = track_layout::place([5 => [10.0, 20.0], 2 => [15.0, 30.0], 7 => [40.0, 40.0]], 80.0);
        $this->assertSame(2, $layout['rows']);
        $this->assertSame(['left' => '12.500%', 'width' => '12.500%', 'row' => 0], $layout['items'][5]);
        $this->assertSame(['left' => '18.750%', 'width' => '18.750%', 'row' => 1], $layout['items'][2]);
        $this->assertSame(['left' => '50.000%', 'width' => '0.000%', 'row' => 0], $layout['items'][7]);
    }

    /**
     * Without a stored length, the last event sets the scale.
     */
    public function test_place_without_duration(): void {
        $layout = track_layout::place([1 => [0.0, 4.0], 2 => [6.0, 8.0]], 0.0);
        $this->assertSame('50.000%', $layout['items'][1]['width']);
        $this->assertSame('75.000%', $layout['items'][2]['left']);
        $this->assertSame(['rows' => 1, 'items' => []], track_layout::place([], 0.0));
    }
}
