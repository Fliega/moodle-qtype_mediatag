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

/**
 * Colour-blind safe tag colours and badge shapes.
 *
 * Colours follow the Okabe-Ito palette. Every tag also has a shape and a number, so a tag can
 * be told apart without colour.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class palette {
    /** @var array<string, string> Colour hex code => language string id. */
    public const COLOURS = [
        '#0072B2' => 'colourblue',
        '#E69F00' => 'colourorange',
        '#009E73' => 'colourgreen',
        '#CC79A7' => 'colourpurple',
        '#56B4E9' => 'coloursky',
        '#D55E00' => 'colourvermillion',
        '#F0E442' => 'colouryellow',
        '#000000' => 'colourblack',
    ];

    /** @var string[] Badge shapes, drawn by the plugin's own SVG templates. */
    public const ICONS = ['circle', 'square', 'triangle', 'diamond', 'star', 'hexagon', 'cross', 'plus'];

    /** @var int Largest number of tags per question; tags 1 to 9 also have hotkeys. */
    public const MAXTAGS = 12;

    /**
     * Options for a colour select.
     *
     * @return array<string, string>
     */
    public static function colour_options(): array {
        $options = [];
        foreach (self::COLOURS as $hex => $string) {
            $options[$hex] = get_string($string, 'qtype_mediatag');
        }
        return $options;
    }

    /**
     * Options for an icon select.
     *
     * @return array<string, string>
     */
    public static function icon_options(): array {
        $options = [];
        foreach (self::ICONS as $icon) {
            $options[$icon] = get_string('icon' . $icon, 'qtype_mediatag');
        }
        return $options;
    }

    /**
     * Default colour for the n-th tag.
     *
     * @param int $tagno 1-based tag number.
     * @return string
     */
    public static function default_colour(int $tagno): string {
        $keys = array_keys(self::COLOURS);
        return $keys[($tagno - 1) % count($keys)];
    }

    /**
     * Default icon for the n-th tag.
     *
     * @param int $tagno 1-based tag number.
     * @return string
     */
    public static function default_icon(int $tagno): string {
        return self::ICONS[($tagno - 1) % count(self::ICONS)];
    }

    /**
     * Normalise a stored or submitted colour.
     *
     * @param string $colour Candidate.
     * @param int $tagno Tag number used for the fallback.
     * @return string
     */
    public static function clean_colour(string $colour, int $tagno): string {
        $colour = strtoupper(trim($colour));
        return array_key_exists($colour, self::COLOURS) ? $colour : self::default_colour($tagno);
    }

    /**
     * Normalise a stored or submitted icon.
     *
     * @param string $icon Candidate.
     * @param int $tagno Tag number used for the fallback.
     * @return string
     */
    public static function clean_icon(string $icon, int $tagno): string {
        return in_array($icon, self::ICONS, true) ? $icon : self::default_icon($tagno);
    }

    /**
     * Text colour with enough contrast on a tag colour.
     *
     * @param string $hex Background colour.
     * @return string '#000000' or '#FFFFFF'.
     */
    public static function text_colour(string $hex): string {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return '#FFFFFF';
        }
        $channels = array_map(function (string $c): float {
            $v = hexdec($c) / 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));
        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        // Pick the text colour with the higher contrast ratio.
        return (1.05 / ($luminance + 0.05)) > (($luminance + 0.05) / 0.05) ? '#FFFFFF' : '#000000';
    }
}
