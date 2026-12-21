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
 * Timeline below the recording: scrubber, playhead and draggable markers.
 *
 * The owner holds the data. The timeline draws the items it is given and reports what the user does.
 *
 * @module     qtype_mediatag/timeline
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {clamp, format, tenth} from 'qtype_mediatag/timeutil';
import {fill, region, shape} from 'qtype_mediatag/dom';

/** @type {Number} Shortest range in seconds. */
export const MINLENGTH = 0.1;

/**
 * Keep receiving the moves of a pointer while it is pressed.
 *
 * @param {HTMLElement} element Element that takes the pointer.
 * @param {PointerEvent} e Pointer down event.
 */
const capture = (element, e) => {
    try {
        element.setPointerCapture(e.pointerId);
    } catch (error) {
        // The pointer is already gone, so there is nothing to follow.
        return;
    }
};

export default class Timeline {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Player root.
     * @param {Object} config Settings.
     * @param {Object} callbacks Functions: onSeek(seconds), and for editable timelines onSelect(id) and
     *                           onChange(id, edge, seconds, final).
     */
    constructor(root, config, callbacks) {
        this.config = config;
        this.callbacks = callbacks;
        this.duration = config.duration || 0;
        this.element = region(root, 'timeline');
        this.scrubber = region(root, 'scrubber');
        this.lane = region(root, 'lane');
        this.playhead = region(root, 'playhead');
        this.blocks = new Map();
        this.addScrubberListeners();
        this.setTime(0);
    }

    /**
     * Change the length of the recording.
     *
     * @param {Number} duration Seconds.
     */
    setDuration(duration) {
        this.duration = duration;
        this.setTime(0);
    }

    /**
     * Move the playhead.
     *
     * @param {Number} time Seconds.
     */
    setTime(time) {
        this.playhead.style.left = this.percent(time);
        const text = fill(this.config.strings.time, {time: format(time), duration: format(this.duration)});
        this.scrubber.setAttribute('aria-valuemax', this.duration.toFixed(1));
        this.scrubber.setAttribute('aria-valuenow', time.toFixed(1));
        this.scrubber.setAttribute('aria-valuetext', text);
    }

    /**
     * Position on the timeline.
     *
     * @param {Number} time Seconds.
     * @returns {String} CSS percentage.
     */
    percent(time) {
        return (this.duration > 0 ? clamp(time / this.duration, 0, 1) * 100 : 0).toFixed(3) + '%';
    }

    /**
     * Time under the pointer.
     *
     * @param {PointerEvent} e Event.
     * @returns {Number} Seconds.
     */
    timeAt(e) {
        const box = this.element.getBoundingClientRect();
        return tenth(clamp((e.clientX - box.left) / box.width, 0, 1) * this.duration);
    }

    /** Seek with the pointer and the keyboard. */
    addScrubberListeners() {
        this.scrubber.addEventListener('pointerdown', (e) => {
            if (e.button === 0) {
                this.callbacks.onSeek(this.timeAt(e));
                capture(this.scrubber, e);
            }
        });
        this.scrubber.addEventListener('pointermove', (e) => {
            if (this.scrubber.hasPointerCapture(e.pointerId)) {
                this.callbacks.onSeek(this.timeAt(e));
            }
        });
        this.scrubber.addEventListener('keydown', (e) => {
            const time = this.keyTarget(e, Number(this.scrubber.getAttribute('aria-valuenow')), 1, 5);
            if (time !== null) {
                this.callbacks.onSeek(time);
            }
        });
    }

    /**
     * New value for a slider key.
     *
     * @param {KeyboardEvent} e Event; consumed when it is a slider key.
     * @param {Number} value Current value.
     * @param {Number} step Step of the arrow keys.
     * @param {Number} page Step of page up, page down and shifted arrow keys.
     * @returns {Number|null} Seconds, or null for other keys.
     */
    keyTarget(e, value, step, page) {
        const small = e.shiftKey ? page : step;
        const targets = {
            ArrowLeft: value - small,
            ArrowDown: value - small,
            ArrowRight: value + small,
            ArrowUp: value + small,
            PageDown: value - page,
            PageUp: value + page,
            Home: 0,
            End: this.duration,
        };
        if (e.ctrlKey || e.altKey || e.metaKey || !Object.hasOwn(targets, e.key)) {
            return null;
        }
        e.preventDefault();
        return tenth(clamp(targets[e.key], 0, this.duration));
    }

    /**
     * Draw the markers.
     *
     * Existing elements are kept, so focus and dragging survive an update.
     *
     * @param {Object[]} items Markers: id, no, start, end, point, label, tag ({colour, textcolour, iconpath}),
     *                         grace, distractor and pending.
     * @param {String|null} selected Id of the selected marker.
     */
    setItems(items, selected = null) {
        const rows = this.assignRows(items);
        const ids = new Set(items.map((item) => item.id));
        this.blocks.forEach((block, id) => {
            if (!ids.has(id) || block.point !== Boolean(items.find((item) => item.id === id).point)) {
                block.element.remove();
                block.grace.remove();
                this.blocks.delete(id);
            }
        });
        items.forEach((item) => {
            if (!this.blocks.has(item.id)) {
                this.blocks.set(item.id, this.createBlock(item));
            }
            this.updateBlock(this.blocks.get(item.id), item, rows.get(item.id), item.id === selected);
        });
        this.lane.style.setProperty('--qmtag-rows', Math.max(1, ...Array.from(rows.values(), (row) => row + 1)));
    }

    /**
     * Put overlapping markers on separate rows. Mirrors qtype_mediatag\output\track_layout.
     *
     * @param {Object[]} items Markers.
     * @returns {Map} Row by id.
     */
    assignRows(items) {
        const ends = [];
        const rows = new Map();
        [...items].sort((a, b) => a.start - b.start || a.end - b.end).forEach((item) => {
            let row = 0;
            while (ends[row] !== undefined && ends[row] > item.start) {
                row++;
            }
            ends[row] = Math.max(item.end, item.start + this.duration * 0.025);
            rows.set(item.id, row);
        });
        return rows;
    }

    /**
     * Create the elements of a marker.
     *
     * @param {Object} item Marker.
     * @returns {Object} Elements.
     */
    createBlock(item) {
        const element = document.createElement('div');
        const body = document.createElement('button');
        const text = document.createElement('span');
        const grace = document.createElement('div');
        element.className = 'qmtag-item';
        element.setAttribute('role', 'group');
        body.type = 'button';
        body.className = 'qmtag-block';
        body.append(text);
        grace.className = 'qmtag-grace';
        element.append(body);
        this.lane.append(grace);
        const block = {element, body, text, grace, point: Boolean(item.point), handles: {}};
        if (!item.pending) {
            body.addEventListener('click', () => this.callbacks.onSelect(item.id));
            (item.point ? ['start'] : ['start', 'end']).forEach((edge) => {
                block.handles[edge] = this.createHandle(block, item.id, edge);
                element.append(block.handles[edge]);
            });
        }
        this.lane.append(element);
        return block;
    }

    /**
     * Create the handle that moves one edge of a marker.
     *
     * @param {Object} block Elements of the marker.
     * @param {String} id Marker id.
     * @param {String} edge 'start' or 'end'.
     * @returns {HTMLElement}
     */
    createHandle(block, id, edge) {
        const handle = document.createElement('div');
        handle.className = `qmtag-handle qmtag-handle-${edge}`;
        handle.tabIndex = 0;
        handle.setAttribute('role', 'slider');
        handle.setAttribute('aria-valuemin', '0');

        const change = (time, final) => {
            const {start, end} = block.item;
            if (!block.point) {
                time = edge === 'start' ? Math.min(time, tenth(end - MINLENGTH)) : Math.max(time, tenth(start + MINLENGTH));
            }
            this.callbacks.onChange(id, edge, time, final);
        };
        handle.addEventListener('pointerdown', (e) => {
            if (e.button === 0) {
                e.preventDefault();
                handle.focus();
                this.callbacks.onSelect(id);
                capture(handle, e);
            }
        });
        handle.addEventListener('pointermove', (e) => {
            if (handle.hasPointerCapture(e.pointerId)) {
                change(this.timeAt(e), false);
            }
        });
        // Also fires when the browser takes the pointer away, so a drag always ends.
        handle.addEventListener('lostpointercapture', () => change(block.item[edge], true));
        handle.addEventListener('keydown', (e) => {
            const time = this.keyTarget(e, block.item[edge], 0.1, 1);
            if (time !== null) {
                e.stopPropagation();
                change(time, true);
            }
        });
        return handle;
    }

    /**
     * Bring the elements of a marker up to date.
     *
     * @param {Object} block Elements.
     * @param {Object} item Marker.
     * @param {Number} row Row on the lane.
     * @param {Boolean} selected Whether the marker is selected.
     */
    updateBlock(block, item, row, selected) {
        const {element, body, text, grace, handles} = block;
        block.item = item;
        const length = item.end - item.start;
        element.style.left = this.percent(item.start);
        element.style.width = this.percent(length);
        element.style.setProperty('--qmtag-row', row);
        element.classList.toggle('qmtag-pin', block.point);
        element.classList.toggle('qmtag-selected', selected);
        element.classList.toggle('qmtag-distractor', Boolean(item.distractor));
        element.classList.toggle('qmtag-pending', Boolean(item.pending));
        element.setAttribute('aria-label', item.label);
        body.setAttribute('aria-label', item.label);
        body.setAttribute('aria-pressed', String(selected));
        body.title = item.label;
        body.style.backgroundColor = item.tag ? item.tag.colour : '';
        body.style.color = item.tag ? item.tag.textcolour : '';
        text.replaceChildren(...(item.tag ? [shape(item.tag.iconpath)] : []), String(item.no || ''));
        grace.hidden = !item.grace;
        if (item.grace) {
            const from = Math.max(0, item.start - item.grace);
            grace.style.left = this.percent(from);
            grace.style.width = this.percent(item.end + item.grace - from);
            grace.style.setProperty('--qmtag-row', row);
        }
        Object.entries(handles).forEach(([edge, handle]) => {
            handle.setAttribute('aria-valuemax', this.duration.toFixed(1));
            handle.setAttribute('aria-valuenow', item[edge].toFixed(1));
            handle.setAttribute('aria-valuetext', format(item[edge]));
            handle.setAttribute('aria-label', this.handleLabel(item, edge));
        });
    }

    /**
     * Accessible name of a handle.
     *
     * @param {Object} item Marker.
     * @param {String} edge 'start' or 'end'.
     * @returns {String}
     */
    handleLabel(item, edge) {
        const strings = this.config.strings;
        if (item.point) {
            return fill(strings.markertime, item);
        }
        return fill(edge === 'start' ? strings.markerstart : strings.markerend, item);
    }
}
