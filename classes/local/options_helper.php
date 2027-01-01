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

/**
 * Defaults, bounds and cleaning of the per-question options.
 *
 * Every write path (form, XML import, restore, test generator) goes through {@see clean()}, so
 * a stored question always holds values the grader can use.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class options_helper {
    /** @var int Largest marker limit an author can set. */
    public const MAXMARKERS_LIMIT = 100;

    /** @var int Largest play limit an author can set. */
    public const MAXPLAYS_LIMIT = 20;

    /** @var int Peaks stored for the waveform. */
    public const WAVEFORM_POINTS = 1000;

    /** @var float Largest position in a recording that the database can hold. */
    public const MAXSECONDS = 999999999.0;

    /** @var float Largest window, grace buffer or weight that the database can hold. */
    public const MAXVALUE = 99999.0;

    /** @var int Largest number of required events that the database can hold. */
    public const MAXREQUIRED = 9999;

    /**
     * Option values for a new question, using the site defaults.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array {
        $config = get_config('qtype_mediatag');
        return [
            'mediatype' => 'audio',
            'interactionmode' => config::MODE_RANGE_TAG,
            'gradingmethod' => config::METHOD_TIOU,
            'mediaduration' => 0,
            'maxplays' => 0,
            'lockspeed' => 0,
            'noseekahead' => 0,
            'showwaveform' => 1,
            'showtranscript' => 1,
            'maxmarkers' => (int)($config->maxmarkers ?? 20),
            'requirenotes' => 0,
            'tiouthreshold' => (float)($config->tiouthreshold ?? 0.5),
            'tiouscoring' => config::SCORING_PROPORTIONAL,
            'strictwindow' => (float)($config->strictwindow ?? 1),
            'maxwindow' => (float)($config->maxwindow ?? 3),
            'kofnrequired' => 0,
            'tagpartial' => (float)($config->tagpartial ?? 0.5),
            'fppenalty' => (float)($config->fppenalty ?? 0.25),
            'autoweight' => 0.7,
            'waveform' => null,
            'correctfeedback' => '',
            'correctfeedbackformat' => FORMAT_HTML,
            'partiallycorrectfeedback' => '',
            'partiallycorrectfeedbackformat' => FORMAT_HTML,
            'incorrectfeedback' => '',
            'incorrectfeedbackformat' => FORMAT_HTML,
            'shownumcorrect' => 0,
        ];
    }

    /**
     * Pick the option fields from form or import data.
     *
     * Percent fields arrive from the form as percentages and are stored as fractions.
     *
     * @param \stdClass $data Form data.
     * @return array<string, mixed>
     */
    public static function from_form(\stdClass $data): array {
        $values = [];
        foreach (\qtype_mediatag::OPTION_FIELDS as $field) {
            if (property_exists($data, $field)) {
                $values[$field] = $data->$field;
            }
        }
        foreach (['tiouthreshold', 'tagpartial', 'fppenalty', 'autoweight'] as $field) {
            $percent = $field . 'percent';
            if (property_exists($data, $percent) && is_numeric(str_replace(',', '.', (string)$data->$percent))) {
                $values[$field] = (float)str_replace(',', '.', (string)$data->$percent) / 100;
            }
        }
        return $values;
    }

    /**
     * Clean and bound option values.
     *
     * @param array $values Raw values; missing keys get defaults.
     * @return array<string, mixed>
     */
    public static function clean(array $values): array {
        $values = array_merge(self::defaults(), array_intersect_key($values, self::defaults()));
        [$mode, $method] = self::mode_and_method((string)$values['interactionmode'], (string)$values['gradingmethod']);
        $strict = self::bounded($values['strictwindow'], self::MAXVALUE);

        return [
            'mediatype' => $values['mediatype'] === 'video' ? 'video' : 'audio',
            'interactionmode' => $mode,
            'gradingmethod' => $method,
            'mediaduration' => self::bounded($values['mediaduration'], self::MAXSECONDS),
            'maxplays' => (int)self::bounded($values['maxplays'], self::MAXPLAYS_LIMIT),
            'lockspeed' => empty($values['lockspeed']) ? 0 : 1,
            'noseekahead' => empty($values['noseekahead']) ? 0 : 1,
            'showwaveform' => empty($values['showwaveform']) ? 0 : 1,
            'showtranscript' => empty($values['showtranscript']) ? 0 : 1,
            'maxmarkers' => max(1, (int)self::bounded($values['maxmarkers'], self::MAXMARKERS_LIMIT)),
            'requirenotes' => (int)(!empty($values['requirenotes']) && $mode === config::MODE_RANGE_CRITIQUE),
            'tiouthreshold' => self::fraction($values['tiouthreshold'], 0.01),
            'tiouscoring' => $values['tiouscoring'] === config::SCORING_FULL ? config::SCORING_FULL : config::SCORING_PROPORTIONAL,
            'strictwindow' => $strict,
            'maxwindow' => max($strict, self::bounded($values['maxwindow'], self::MAXVALUE)),
            'kofnrequired' => (int)self::bounded($values['kofnrequired'], self::MAXREQUIRED),
            'tagpartial' => self::fraction($values['tagpartial']),
            'fppenalty' => self::fraction($values['fppenalty']),
            'autoweight' => self::fraction($values['autoweight']),
            'waveform' => self::clean_waveform($values['waveform']),
        ];
    }

    /**
     * A known interaction mode and a grading method that suits it.
     *
     * @param string $mode Submitted mode.
     * @param string $method Submitted method.
     * @return string[] Mode and method.
     */
    public static function mode_and_method(string $mode, string $method): array {
        $mode = in_array($mode, config::modes(), true) ? $mode : config::MODE_RANGE_TAG;
        $methods = config::methods_for_mode($mode);
        return [$mode, in_array($method, $methods, true) ? $method : $methods[0]];
    }

    /**
     * Read a number typed with a decimal point or comma.
     *
     * @param mixed $value Value.
     * @return float 0 when the value is not a number.
     */
    public static function number($value): float {
        $value = str_replace(',', '.', trim((string)$value));
        return is_numeric($value) ? (float)$value : 0.0;
    }

    /**
     * Read a number that fits into its database column. Imported files can hold any number, also "1e999".
     *
     * @param mixed $value Value.
     * @param float $max Largest value.
     * @return float Between 0 and the largest value, with three places.
     */
    public static function bounded($value, float $max): float {
        return round(min($max, max(0.0, self::number($value))), 3);
    }

    /**
     * Read a fraction between a minimum and 1, rounded to three places.
     *
     * @param mixed $value Value.
     * @param float $min Smallest allowed value.
     * @return float
     */
    private static function fraction($value, float $min = 0.0): float {
        return round(min(1.0, max($min, self::number($value))), 3);
    }

    /**
     * Validate the precomputed waveform peaks.
     *
     * @param mixed $waveform JSON array of integers 0 to 255.
     * @return string|null Canonical JSON or null when unusable.
     */
    public static function clean_waveform($waveform): ?string {
        if (!is_string($waveform) || $waveform === '' || strlen($waveform) > self::WAVEFORM_POINTS * 4 + 2) {
            return null;
        }
        $peaks = json_decode($waveform, true);
        if (!is_array($peaks) || count($peaks) < 10 || count($peaks) > self::WAVEFORM_POINTS) {
            return null;
        }
        $clean = [];
        foreach ($peaks as $peak) {
            if (!is_numeric($peak)) {
                return null;
            }
            $clean[] = min(255, max(0, (int)$peak));
        }
        return json_encode($clean);
    }
}
