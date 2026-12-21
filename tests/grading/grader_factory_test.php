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

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\grader_factory::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\hybrid_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\grading\config::class)]
/**
 * Tests for picking the grading strategy and for the hybrid suggestion.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\grading\grader_factory
 * @covers     \qtype_mediatag\grading\hybrid_grader
 * @covers     \qtype_mediatag\grading\config
 */
final class grader_factory_test extends \basic_testcase {
    /**
     * Each mode gets the strategy it asked for, or the mode default when the pair does not fit.
     *
     * @param string $mode Interaction mode.
     * @param string $method Grading method.
     * @param string $class Expected grader class.
     * @dataProvider create_provider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('create_provider')]
    public function test_create(string $mode, string $method, string $class): void {
        $this->assertInstanceOf($class, grader_factory::create(new config($mode, $method)));
    }

    /**
     * Data for {@see test_create()}.
     *
     * @return array
     */
    public static function create_provider(): array {
        return [
            'range t-IoU' => [config::MODE_RANGE_TAG, config::METHOD_TIOU, tiou_grader::class],
            'range K of N' => [config::MODE_RANGE_NOTAGS, config::METHOD_KOFN, kofn_grader::class],
            'point proximity' => [config::MODE_POINT, config::METHOD_PROXIMITY, proximity_grader::class],
            'point with t-IoU falls back' => [config::MODE_POINT, config::METHOD_TIOU, proximity_grader::class],
            'critique hybrid' => [config::MODE_RANGE_CRITIQUE, config::METHOD_HYBRID, hybrid_grader::class],
            'hybrid outside critique falls back' => [config::MODE_RANGE_TAG, config::METHOD_HYBRID, tiou_grader::class],
            'unknown method' => [config::MODE_RANGE_TAG, 'nonsense', tiou_grader::class],
        ];
    }

    /**
     * The hybrid suggestion scales the automatic fraction by the automatic share.
     */
    public function test_hybrid_suggested_fraction(): void {
        $result = new result(0.8, [], []);
        $this->assertEqualsWithDelta(0.48, hybrid_grader::suggested_fraction($result, 0.6), 1e-9);
        $this->assertEqualsWithDelta(0.8, hybrid_grader::suggested_fraction($result, 1.5), 1e-9);
        $this->assertSame(0.0, hybrid_grader::suggested_fraction($result, -1));
    }

    /**
     * Mode helpers.
     */
    public function test_config_modes(): void {
        $this->assertCount(4, config::modes());
        $this->assertCount(4, config::methods());
        $this->assertFalse(config::mode_uses_tags(config::MODE_RANGE_NOTAGS));
        $this->assertTrue(config::mode_uses_tags(config::MODE_POINT));
        $this->assertFalse(config::mode_requires_tags(config::MODE_POINT));
        $this->assertTrue(config::mode_requires_tags(config::MODE_RANGE_CRITIQUE));
        $this->assertTrue((new config(config::MODE_POINT))->is_point_mode());
        $this->assertSame([config::METHOD_PROXIMITY, config::METHOD_KOFN], config::methods_for_mode(config::MODE_POINT));
    }
}
