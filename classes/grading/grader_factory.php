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
 * Picks the grading strategy for a question.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grader_factory {
    /**
     * Grader for a configuration.
     *
     * A method that does not fit the mode (for example data imported from elsewhere) falls back
     * to the default for the mode instead of failing during an exam.
     *
     * @param config $config Grading parameters.
     * @return grader
     */
    public static function create(config $config): grader {
        $method = $config->method;
        if (!in_array($method, config::methods_for_mode($config->mode), true)) {
            $method = $config->is_point_mode() ? config::METHOD_PROXIMITY : config::METHOD_TIOU;
        }
        return match ($method) {
            config::METHOD_PROXIMITY => new proximity_grader($config),
            config::METHOD_KOFN => new kofn_grader($config),
            config::METHOD_HYBRID => new hybrid_grader($config),
            default => new tiou_grader($config),
        };
    }
}
