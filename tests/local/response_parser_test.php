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

namespace qtype_mediatag\local;

use qtype_mediatag\grading\config;
use qtype_mediatag\grading\marker;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_mediatag\local\response_parser::class)]
/**
 * Tests for cleaning submitted markers.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_mediatag\local\response_parser
 */
final class response_parser_test extends \basic_testcase {
    /**
     * Parse with a range and tag parser for a 60 second clip with tags 1 and 2.
     *
     * @param mixed $data Data to encode, or a raw string.
     * @param string $mode Interaction mode.
     * @param int $max Largest number of markers.
     * @return array[] Markers as arrays.
     */
    private static function parse($data, string $mode = config::MODE_RANGE_TAG, int $max = 20): array {
        $parser = new response_parser($mode, [1, 2], $max, 60.0);
        $json = is_string($data) ? $data : json_encode($data);
        return array_map(fn(marker $m): array => $m->to_array(), $parser->parse($json));
    }

    /**
     * Valid markers are kept, sorted and numbered from 1.
     */
    public function test_sorting_and_numbering(): void {
        $markers = self::parse([
            ['start' => 30, 'end' => 32.5, 'tag' => 2],
            ['start' => 14.2, 'end' => 19.8, 'tag' => 1],
        ]);
        $this->assertSame([1, 2], array_keys($markers));
        $this->assertSame(['start' => 14.2, 'end' => 19.8, 'tag' => 1, 'note' => ''], $markers[1]);
        $this->assertSame(30.0, $markers[2]['start']);
    }

    /**
     * Times are clamped, swapped and rounded; bad entries are dropped.
     */
    public function test_cleaning(): void {
        $markers = self::parse([
            ['start' => -5, 'end' => 2.34567],
            ['start' => 50, 'end' => 45],
            ['start' => 55, 'end' => 999],
            ['start' => 'abc', 'end' => 3],
            ['end' => 3],
            'not a marker',
            ['start' => 7],
            ['start' => 8, 'end' => 9, 'tag' => 7],
            ['start' => 10, 'end' => 11, 'tag' => 'x'],
        ]);
        $this->assertSame([
            ['start' => 0.0, 'end' => 2.346, 'tag' => 0, 'note' => ''],
            ['start' => 7.0, 'end' => 7.0, 'tag' => 0, 'note' => ''],
            ['start' => 8.0, 'end' => 9.0, 'tag' => 0, 'note' => ''],
            ['start' => 10.0, 'end' => 11.0, 'tag' => 0, 'note' => ''],
            ['start' => 45.0, 'end' => 50.0, 'tag' => 0, 'note' => ''],
            ['start' => 55.0, 'end' => 60.0, 'tag' => 0, 'note' => ''],
        ], array_values($markers));
    }

    /**
     * What each mode keeps: points collapse, tags and notes only where the mode uses them.
     */
    public function test_modes(): void {
        $data = [['start' => 5, 'end' => 9, 'tag' => 1, 'note' => ' Rate <90, "slow" & steady: p<0.05 in <b>all</b> ']];
        $this->assertSame(['start' => 5.0, 'end' => 5.0, 'tag' => 1, 'note' => ''], self::parse($data, config::MODE_POINT)[1]);
        $this->assertSame(0, self::parse($data, config::MODE_RANGE_NOTAGS)[1]['tag']);
        $this->assertSame('', self::parse($data)[1]['note']);
        $this->assertSame(
            'Rate <90, "slow" & steady: p<0.05 in <b>all</b>',
            self::parse($data, config::MODE_RANGE_CRITIQUE)[1]['note']
        );
        $long = [['start' => 5, 'end' => 9, 'note' => str_repeat('a', 3000)]];
        $this->assertSame(response_parser::MAXNOTELENGTH, strlen(self::parse($long, config::MODE_RANGE_CRITIQUE)[1]['note']));
    }

    /**
     * Garbage, oversized payloads and the marker limit.
     */
    public function test_limits(): void {
        $this->assertSame([], self::parse(''));
        $this->assertSame([], self::parse('null'));
        $this->assertSame([], self::parse('{"start": 3'));
        $this->assertSame([], self::parse('"text"'));
        $big = '[{"start": 1, "note": "' . str_repeat('a', response_parser::MAXPAYLOAD) . '"}]';
        $this->assertSame([], self::parse($big, config::MODE_RANGE_CRITIQUE));
        $many = [];
        for ($i = 0; $i < 10; $i++) {
            $many[] = ['start' => 50 - $i, 'end' => 51 - $i];
        }
        $kept = self::parse($many, config::MODE_RANGE_NOTAGS, 3);
        $this->assertCount(3, $kept);
        // The first three submitted are kept, then sorted.
        $this->assertSame([48.0, 49.0, 50.0], array_column($kept, 'start'));
        $this->assertSame([], (new response_parser(config::MODE_RANGE_TAG, [], 5, 0))->parse(null));
    }

    /**
     * Encoding is canonical and round-trips.
     */
    public function test_encode(): void {
        $this->assertSame('', response_parser::encode([]));
        $markers = [1 => new marker(1, 1.234, 2, 1, 'Café')];
        $json = response_parser::encode($markers);
        $this->assertSame('[{"start":1.234,"end":2.0,"tag":1,"note":""}]', response_parser::encode(
            (new response_parser(config::MODE_RANGE_TAG, [1], 5, 0))->parse($json)
        ));
        $this->assertStringContainsString('Café', $json);
    }

    /**
     * The longest answer that the page allows is kept as a whole, also with letters that need several bytes.
     */
    public function test_longest_answer(): void {
        $note = str_repeat('発', response_parser::MAXNOTELENGTH);
        $entries = [];
        for ($i = 0; $i < \qtype_mediatag\local\options_helper::MAXMARKERS_LIMIT; $i++) {
            $entries[] = ['start' => $i / 10, 'end' => $i / 10 + 0.1, 'tag' => 0, 'note' => $note];
        }
        $parser = new response_parser(config::MODE_RANGE_CRITIQUE, [], 100, 60);
        $markers = $parser->parse(json_encode($entries, JSON_UNESCAPED_UNICODE));
        $this->assertCount(100, $markers);
        $this->assertSame($note, $markers[100]->note);
    }
}
