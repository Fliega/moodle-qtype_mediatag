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

/**
 * Turns the submitted marker JSON into clean marker objects.
 *
 * The browser is never trusted: entries that are not well-formed are dropped, times are
 * clamped to the media, unknown tags become "no tag", notes are cleaned and shortened, and the
 * number of markers is capped.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class response_parser {
    /** @var int Longest note kept, in characters. */
    public const MAXNOTELENGTH = 2000;

    /** @var int Largest accepted JSON payload, in bytes (well above 100 markers with full notes). */
    public const MAXPAYLOAD = 262144;

    /**
     * Constructor.
     *
     * @param string $mode Interaction mode.
     * @param int[] $tagnos Valid tag numbers.
     * @param int $maxmarkers Largest number of markers kept.
     * @param float $duration Media length in seconds, 0 when unknown.
     */
    public function __construct(
        /** @var string Interaction mode. */
        private readonly string $mode,
        /** @var int[] Valid tag numbers. */
        private readonly array $tagnos,
        /** @var int Largest number of markers kept. */
        private readonly int $maxmarkers,
        /** @var float Media length in seconds. */
        private readonly float $duration,
    ) {
    }

    /**
     * Parse a response.
     *
     * @param string|null $json Submitted JSON.
     * @return marker[] Markers keyed and numbered from 1, ordered by start time.
     */
    public function parse(?string $json): array {
        $data = (strlen((string)$json) > self::MAXPAYLOAD) ? null : json_decode((string)$json, true);
        if (!is_array($data)) {
            return [];
        }

        $clean = [];
        foreach ($data as $entry) {
            $entry = is_array($entry) ? $this->parse_entry($entry) : null;
            if ($entry === null) {
                continue;
            }
            $clean[] = $entry;
            if (count($clean) >= $this->maxmarkers) {
                break;
            }
        }

        usort($clean, fn(array $a, array $b): int => [$a['start'], $a['end']] <=> [$b['start'], $b['end']]);

        $markers = [];
        foreach ($clean as $i => $entry) {
            $no = $i + 1;
            $markers[$no] = new marker($no, $entry['start'], $entry['end'], $entry['tag'], $entry['note']);
        }
        return $markers;
    }

    /**
     * Clean one submitted marker.
     *
     * @param array $entry Decoded entry.
     * @return array|null Clean start, end, tag and note, or null when the entry has no usable start.
     */
    private function parse_entry(array $entry): ?array {
        if (!isset($entry['start']) || !is_numeric($entry['start'])) {
            return null;
        }
        $start = $this->clamp((float)$entry['start']);
        $end = (isset($entry['end']) && is_numeric($entry['end'])) ? $this->clamp((float)$entry['end']) : $start;
        if ($this->mode === config::MODE_POINT) {
            $end = $start;
        } else if ($end < $start) {
            [$start, $end] = [$end, $start];
        }
        return [
            'start' => round($start, 3),
            'end' => round($end, 3),
            'tag' => $this->parse_tag($entry['tag'] ?? null),
            'note' => $this->parse_note($entry['note'] ?? null),
        ];
    }

    /**
     * Clean a submitted tag number.
     *
     * @param mixed $tag Submitted value.
     * @return int A valid tag number, or 0.
     */
    private function parse_tag($tag): int {
        if (!config::mode_uses_tags($this->mode) || !is_numeric($tag)) {
            return 0;
        }
        return in_array((int)$tag, $this->tagnos, true) ? (int)$tag : 0;
    }

    /**
     * Clean a submitted note; notes are only kept in critique mode.
     *
     * A note is plain text: it is kept as written, also "p<0.05", and escaped wherever it is shown.
     *
     * @param mixed $note Submitted value.
     * @return string
     */
    private function parse_note($note): string {
        if ($this->mode !== config::MODE_RANGE_CRITIQUE || !is_string($note)) {
            return '';
        }
        return \core_text::substr(trim(clean_param($note, PARAM_RAW)), 0, self::MAXNOTELENGTH);
    }

    /**
     * Encode markers in the canonical stored form.
     *
     * @param marker[] $markers Markers.
     * @return string JSON, '' when there are no markers.
     */
    public static function encode(array $markers): string {
        if (!$markers) {
            return '';
        }
        return json_encode(
            array_values(array_map(fn(marker $m) => $m->to_array(), $markers)),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
        );
    }

    /**
     * Limit a time to the media.
     *
     * @param float $time Seconds.
     * @return float
     */
    private function clamp(float $time): float {
        if (!is_finite($time) || $time < 0.0) {
            return 0.0;
        }
        if ($this->duration > 0.0 && $time > $this->duration) {
            return $this->duration;
        }
        return $time;
    }
}
