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

/**
 * Small DOM helpers shared by the player, the editor and the review screen.
 *
 * @module     qtype_mediatag/dom
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SVGNS = 'http://www.w3.org/2000/svg';

/**
 * Find a named region.
 *
 * @param {HTMLElement} root Player root.
 * @param {String} name Region name.
 * @returns {HTMLElement|null}
 */
export const region = (root, name) => root.querySelector(`[data-qmtag-region="${name}"]`);

/**
 * Find the button of an action.
 *
 * @param {HTMLElement} root Player root.
 * @param {String} name Action name.
 * @returns {HTMLElement|null}
 */
export const action = (root, name) => root.querySelector(`[data-qmtag-action="${name}"]`);

/**
 * Read the settings of a player.
 *
 * @param {HTMLElement} root Player root.
 * @returns {Object}
 */
export const readConfig = (root) => JSON.parse(root.dataset.qmtagConfig);

/**
 * Fill the {placeholders} of a text.
 *
 * @param {String} text Text.
 * @param {Object} values Values by placeholder name.
 * @returns {String}
 */
export const fill = (text, values) => text.replace(/\{(\w+)\}/g, (all, name) => (name in values ? String(values[name]) : all));

/**
 * Whether typed characters belong to a form control rather than to the shortcuts.
 *
 * @param {HTMLElement} element Focused element.
 * @returns {Boolean}
 */
export const isTyping = (element) => element.matches('input:not([type="button"]), textarea, select, [contenteditable="true"]');

/**
 * Show a message in the status line, which screen readers announce.
 *
 * @param {HTMLElement} root Player root.
 * @param {String} text Message.
 */
export const announce = (root, text) => {
    region(root, 'status').textContent = text;
};

/**
 * Create a tag shape.
 *
 * @param {String} path SVG path in a 16 by 16 box.
 * @returns {SVGElement}
 */
export const shape = (path) => {
    const svg = document.createElementNS(SVGNS, 'svg');
    svg.setAttribute('viewBox', '0 0 16 16');
    svg.setAttribute('class', 'qmtag-shape');
    svg.setAttribute('aria-hidden', 'true');
    const element = document.createElementNS(SVGNS, 'path');
    element.setAttribute('d', path);
    svg.append(element);
    return svg;
};
