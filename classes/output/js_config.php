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

use qtype_mediatag\grading\config;
use qtype_mediatag\local\palette;

/**
 * Settings passed to the browser modules through a data attribute.
 *
 * Nothing in here may reveal the targets or distractors: students can read the page source.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class js_config {
    /**
     * Settings of the student player and the review screen.
     *
     * @param \question_attempt $qa The attempt.
     * @return string JSON.
     */
    public static function for_attempt(\question_attempt $qa): string {
        /** @var \qtype_mediatag_question $question */
        $question = $qa->get_question();
        // Playback limits end with the attempt, so reviewing is free.
        $limited = !$qa->get_state()->is_finished();
        return self::encode([
            'point' => $question->config->is_point_mode(),
            'usetags' => $question->uses_tags(),
            'usenotes' => $question->config->mode === config::MODE_RANGE_CRITIQUE,
            'duration' => (float)$question->mediaduration,
            'maxmarkers' => (int)$question->maxmarkers,
            'maxplays' => $limited ? (int)$question->maxplays : 0,
            'lockspeed' => $limited && $question->lockspeed,
            'noseekahead' => $limited && $question->noseekahead,
            'storagekey' => $limited ? 'qtype_mediatag/' . $qa->get_usage_id() . '/' . $qa->get_slot() : '',
            'waveform' => self::waveform($question->showwaveform ? $question->waveform : null),
            'tags' => array_values(array_map([palette::class, 'export_tag'], $question->uses_tags() ? $question->tags : [])),
            'strings' => self::strings(),
        ]);
    }

    /**
     * Settings of the play-and-mark editor.
     *
     * @param float $waveformmaxmb Largest file decoded for the waveform, in megabytes.
     * @return string JSON.
     */
    public static function for_editor(float $waveformmaxmb): string {
        $colours = [];
        foreach (array_keys(palette::COLOURS) as $hex) {
            $colours[$hex] = palette::text_colour($hex);
        }
        return self::encode([
            'duration' => 0,
            'waveformmaxbytes' => (int)round($waveformmaxmb * 1048576),
            'waveformpoints' => \qtype_mediatag\local\options_helper::WAVEFORM_POINTS,
            'colours' => $colours,
            'icons' => palette::ICON_PATHS,
            'strings' => self::strings() + self::editor_strings(),
        ]);
    }

    /**
     * Texts with {placeholders} the scripts fill in.
     *
     * @return array<string, string>
     */
    private static function strings(): array {
        $marker = (object)['no' => '{no}', 'time' => '{time}', 'tag' => '{tag}'];
        return [
            'time' => get_string('jstime', 'qtype_mediatag', (object)['time' => '{time}', 'duration' => '{duration}']),
            'range' => get_string('jsrange', 'qtype_mediatag', (object)['start' => '{start}', 'end' => '{end}']),
            'marker' => get_string('jsmarker', 'qtype_mediatag', $marker),
            'markernotag' => get_string('jsmarkernotag', 'qtype_mediatag', $marker),
            'markerstart' => get_string('jsmarkerstart', 'qtype_mediatag', '{no}'),
            'markerend' => get_string('jsmarkerend', 'qtype_mediatag', '{no}'),
            'markertime' => get_string('jsmarkertime', 'qtype_mediatag', '{no}'),
            'markertag' => get_string('jsmarkertag', 'qtype_mediatag', '{no}'),
            'markernote' => get_string('jsmarkernote', 'qtype_mediatag', '{no}'),
            'markerselect' => get_string('jsmarkerselect', 'qtype_mediatag', '{no}'),
            'markerpreview' => get_string('jsmarkerpreview', 'qtype_mediatag', '{no}'),
            'markerdelete' => get_string('jsmarkerdelete', 'qtype_mediatag', '{no}'),
            'choosetag' => get_string('jschoosetag', 'qtype_mediatag', $marker),
            'deleted' => get_string('jsdeleted', 'qtype_mediatag', '{no}'),
            'startset' => get_string('jsstartset', 'qtype_mediatag', '{time}'),
            'nostart' => get_string('jsnostart', 'qtype_mediatag'),
            'tooshort' => get_string('jstooshort', 'qtype_mediatag'),
            'badtime' => get_string('jsbadtime', 'qtype_mediatag'),
            'toomany' => get_string('jstoomany', 'qtype_mediatag', '{max}'),
            'playsleft' => get_string('jsplaysleft', 'qtype_mediatag', (object)['left' => '{left}', 'max' => '{max}']),
            'noplays' => get_string('jsnoplays', 'qtype_mediatag'),
            'noskip' => get_string('jsnoskip', 'qtype_mediatag'),
            'mediaerror' => get_string('jsmediaerror', 'qtype_mediatag'),
            'play' => get_string('play', 'qtype_mediatag'),
            'pause' => get_string('pause', 'qtype_mediatag'),
        ];
    }

    /**
     * Texts only the editor needs.
     *
     * @return array<string, string>
     */
    private static function editor_strings(): array {
        $event = (object)['no' => '{no}', 'time' => '{time}'];
        return [
            'target' => get_string('jstarget', 'qtype_mediatag', $event),
            'distractor' => get_string('jsdistractor', 'qtype_mediatag', $event),
            'eventdeleted' => get_string('jseventdeleted', 'qtype_mediatag', '{no}'),
            'tagset' => get_string('jstagset', 'qtype_mediatag', (object)['no' => '{no}', 'tag' => '{tag}']),
            'notag' => get_string('jsnotag', 'qtype_mediatag', '{no}'),
            'waveformbusy' => get_string('jswaveformbusy', 'qtype_mediatag'),
            'waveformready' => get_string('jswaveformready', 'qtype_mediatag'),
            'waveformtoobig' => get_string('jswaveformtoobig', 'qtype_mediatag'),
            'waveformfailed' => get_string('jswaveformfailed', 'qtype_mediatag'),
        ];
    }

    /**
     * Decode stored peaks.
     *
     * @param string|null $waveform JSON.
     * @return int[]|null
     */
    private static function waveform(?string $waveform): ?array {
        $peaks = $waveform ? json_decode($waveform, true) : null;
        return is_array($peaks) ? $peaks : null;
    }

    /**
     * Encode settings.
     *
     * @param array $settings Settings.
     * @return string
     */
    private static function encode(array $settings): string {
        return json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
