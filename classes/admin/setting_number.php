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

namespace qtype_mediatag\admin;

/**
 * Admin setting for a number within a range.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_number extends \admin_setting_configtext {
    /** @var float Smallest allowed value. */
    protected float $min;

    /** @var float Largest allowed value. */
    protected float $max;

    /**
     * Constructor.
     *
     * @param string $name Setting name, component/name.
     * @param string $visiblename Label.
     * @param string $description Description.
     * @param float|int $defaultsetting Default value.
     * @param float $min Smallest allowed value.
     * @param float $max Largest allowed value.
     * @param bool $integer Whether only whole numbers are allowed.
     */
    public function __construct(
        string $name,
        string $visiblename,
        string $description,
        float|int $defaultsetting,
        float $min,
        float $max,
        bool $integer = false
    ) {
        $this->min = $min;
        $this->max = $max;
        parent::__construct(
            $name,
            $visiblename,
            $description,
            (string)$defaultsetting,
            $integer ? PARAM_INT : PARAM_FLOAT,
            6
        );
    }

    #[\Override]
    public function validate($data) {
        $value = str_replace(',', '.', trim((string)$data));
        if (!is_numeric($value) || ($this->paramtype === PARAM_INT && (string)(int)$value !== $value)) {
            return get_string('errorsettingnumber', 'qtype_mediatag', (object)['min' => $this->min, 'max' => $this->max]);
        }
        if ((float)$value < $this->min || (float)$value > $this->max) {
            return get_string('errorsettingnumber', 'qtype_mediatag', (object)['min' => $this->min, 'max' => $this->max]);
        }
        return true;
    }

    #[\Override]
    public function write_setting($data) {
        return parent::write_setting(str_replace(',', '.', trim((string)$data)));
    }
}
