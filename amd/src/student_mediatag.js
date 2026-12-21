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
 * Marking tools for students.
 *
 * The markers live in this module. Every change updates the timeline, the table and the hidden response field.
 *
 * @module     qtype_mediatag/student_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {markFormAsDirty} from 'core_form/changechecker';
import {clamp, format, parse, tenth} from 'qtype_mediatag/timeutil';
import {action, announce, fill, isTyping, readConfig, region} from 'qtype_mediatag/dom';
import Player from 'qtype_mediatag/player';
import Timeline, {MINLENGTH} from 'qtype_mediatag/timeline';
import {init as initTranscript} from 'qtype_mediatag/transcript';
import {draw} from 'qtype_mediatag/waveform_core';

/** @type {Number} Seconds played before and after a marker in the preview. */
const MARGIN = 1;

/** @type {String} Id of the range that has a start but no end yet. */
const PENDING = 'pending';

class Marking {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Player root.
     */
    constructor(root) {
        this.root = root;
        this.config = readConfig(root);
        this.strings = this.config.strings;
        this.field = region(root, 'markers');
        this.playsfield = region(root, 'plays');
        this.rows = new Map();
        this.lastid = 0;
        this.selected = null;
        this.pending = null;
        this.markers = this.load();

        this.timeline = null;
        this.player = new Player(root, this.config, {
            onTime: (time) => this.onTime(time),
            onDuration: (duration) => {
                this.timeline.setDuration(duration);
                this.render();
            },
            onPlays: (plays) => this.store(this.playsfield, plays),
        });
        this.timeline = new Timeline(root, this.config, {
            onSeek: (time) => this.player.seek(time),
            onSelect: (id) => this.select(id),
            onChange: (id, edge, time, final) => this.move(id, edge, time, final),
        });
        this.timeline.setDuration(this.player.duration);
        this.player.restore(Number(this.playsfield.value) || 0);
        draw(root.querySelector('.qmtag-waveform'), this.config.waveform);
        const track = this.player.media.querySelector('track');
        if (track) {
            initTranscript(root, track, (time) => this.player.seek(time));
        }
        this.addListeners();
        this.render();
    }

    /**
     * Read the markers of the saved response.
     *
     * @returns {Object[]}
     */
    load() {
        if (!this.field.value) {
            return [];
        }
        return JSON.parse(this.field.value).map((marker) => ({...marker, id: this.newId()}));
    }

    /**
     * Id for a new marker, unique on this page view.
     *
     * @returns {String}
     */
    newId() {
        return 'm' + (++this.lastid);
    }

    /** Listen to the marking buttons and the shortcuts. */
    addListeners() {
        action(this.root, 'markstart').addEventListener('click', () => this.markStart());
        action(this.root, 'markend')?.addEventListener('click', () => this.markEnd());
        action(this.root, 'preview').addEventListener('click', () => this.preview(this.selected));
        region(this.root, 'tagpanel')?.addEventListener('click', (e) => {
            const button = e.target.closest('[data-qmtag-tag]');
            if (button) {
                this.setTag(this.selected, Number(button.dataset.qmtagTag), true);
            }
        });
        this.root.addEventListener('keydown', (e) => this.onKey(e));
    }

    /**
     * Handle a shortcut.
     *
     * @param {KeyboardEvent} e Event.
     */
    onKey(e) {
        if (e.ctrlKey || e.altKey || e.metaKey || e.defaultPrevented || isTyping(e.target)) {
            return;
        }
        const key = e.key.toLowerCase();
        const actions = {
            i: () => this.markStart(),
            o: () => !this.config.point && this.markEnd(),
            r: () => this.preview(this.selected),
            'delete': () => this.remove(this.selected),
        };
        if (Object.hasOwn(actions, key)) {
            actions[key]();
        } else if (/^[1-9]$/.test(key) && this.config.usetags) {
            this.setTag(this.selected, Number(key), true);
        } else if (!this.player.handleKey(key)) {
            return;
        }
        e.preventDefault();
    }

    /**
     * The playhead moved.
     *
     * @param {Number} time Seconds.
     */
    onTime(time) {
        this.timeline?.setTime(time);
        if (this.pending !== null) {
            this.drawTimeline();
        }
    }

    /**
     * Current position in tenths of a second, inside the recording.
     *
     * @returns {Number}
     */
    now() {
        return clamp(tenth(this.player.time), 0, this.player.duration);
    }

    /** Set the start of a range, or drop a pin. */
    markStart() {
        if (this.markers.length >= this.config.maxmarkers) {
            announce(this.root, fill(this.strings.toomany, {max: this.config.maxmarkers}));
            return;
        }
        if (this.config.point) {
            this.add(this.now(), this.now());
            return;
        }
        this.pending = this.now();
        announce(this.root, fill(this.strings.startset, {time: format(this.pending)}));
        this.render();
    }

    /** Set the end of the range and create the marker. */
    markEnd() {
        if (this.pending === null) {
            announce(this.root, this.strings.nostart);
            return;
        }
        const end = this.now();
        if (end < this.pending + MINLENGTH - 0.01) {
            announce(this.root, this.strings.tooshort);
            return;
        }
        const start = this.pending;
        this.pending = null;
        this.add(start, end);
    }

    /**
     * Add a marker and select it.
     *
     * @param {Number} start Start in seconds.
     * @param {Number} end End in seconds.
     */
    add(start, end) {
        const marker = {id: this.newId(), start, end, tag: 0, note: ''};
        this.markers.push(marker);
        this.selected = marker.id;
        this.commit();
        announce(this.root, this.config.usetags
            ? fill(this.strings.choosetag, {no: this.number(marker), time: this.timeText(marker)})
            : this.label(marker));
    }

    /**
     * Find a marker.
     *
     * @param {String|null} id Marker id.
     * @returns {Object|undefined}
     */
    find(id) {
        return this.markers.find((marker) => marker.id === id);
    }

    /**
     * Number of a marker in time order.
     *
     * @param {Object} marker Marker.
     * @returns {Number}
     */
    number(marker) {
        return this.markers.indexOf(marker) + 1;
    }

    /**
     * Select a marker.
     *
     * @param {String} id Marker id.
     */
    select(id) {
        if (this.selected !== id) {
            this.selected = id;
            this.render();
            announce(this.root, this.label(this.find(id)));
        }
    }

    /**
     * Move one edge of a marker.
     *
     * @param {String} id Marker id.
     * @param {String} edge 'start' or 'end'.
     * @param {Number} time Seconds.
     * @param {Boolean} final False while dragging.
     */
    move(id, edge, time, final) {
        const marker = this.find(id);
        if (!marker) {
            return;
        }
        marker[edge] = time;
        if (this.config.point) {
            marker.end = time;
        }
        if (final) {
            this.commit();
            announce(this.root, this.label(marker));
        } else {
            this.drawTimeline();
            this.updateRow(marker);
        }
    }

    /**
     * Choose the tag of a marker.
     *
     * @param {String|null} id Marker id.
     * @param {Number} tag Tag number.
     * @param {Boolean} writenote Continue with the observation, when the question asks for one.
     */
    setTag(id, tag, writenote = false) {
        const marker = this.find(id);
        if (!marker || (tag && !this.tag(tag))) {
            return;
        }
        marker.tag = tag;
        this.commit();
        announce(this.root, this.label(marker));
        if (writenote && this.config.usenotes && !marker.note) {
            this.rows.get(id).fields.note.focus();
        }
    }

    /**
     * Delete a marker.
     *
     * @param {String|null} id Marker id.
     */
    remove(id) {
        const marker = this.find(id);
        if (!marker) {
            return;
        }
        const index = this.markers.indexOf(marker);
        this.markers.splice(index, 1);
        this.selected = null;
        this.commit();
        announce(this.root, fill(this.strings.deleted, {no: index + 1}));
        const next = this.markers[index] || this.markers[index - 1];
        (next ? this.rows.get(next.id).fields.select : action(this.root, 'markstart')).focus();
    }

    /**
     * Play a marker with a little context.
     *
     * @param {String|null} id Marker id.
     */
    preview(id) {
        const marker = this.find(id);
        if (marker) {
            this.player.playSegment(marker.start - MARGIN, marker.end + MARGIN, true);
        }
    }

    /**
     * Tag settings.
     *
     * @param {Number} no Tag number.
     * @returns {Object|undefined}
     */
    tag(no) {
        return this.config.tags.find((tag) => tag.no === no);
    }

    /**
     * Time of a marker in words.
     *
     * @param {Object} marker Marker.
     * @returns {String}
     */
    timeText(marker) {
        return this.config.point ? format(marker.start)
            : fill(this.strings.range, {start: format(marker.start), end: format(marker.end)});
    }

    /**
     * Description of a marker for screen readers.
     *
     * @param {Object} marker Marker.
     * @returns {String}
     */
    label(marker) {
        const tag = this.tag(marker.tag);
        return fill(tag ? this.strings.marker : this.strings.markernotag, {
            no: this.number(marker),
            time: this.timeText(marker),
            tag: tag ? tag.label : '',
        });
    }

    /** Sort, draw and store the markers. */
    commit() {
        this.markers.sort((a, b) => a.start - b.start || a.end - b.end);
        this.render();
        this.storeMarkers();
    }

    /** Write the markers to the response. */
    storeMarkers() {
        this.store(this.field, this.markers.length
            ? JSON.stringify(this.markers.map(({start, end, tag, note}) => ({start, end, tag, note}))) : '');
    }

    /**
     * Change a response field and tell the quiz about it.
     *
     * @param {HTMLInputElement} field Hidden field.
     * @param {String|Number} value New value.
     */
    store(field, value) {
        if (field.value === String(value)) {
            return;
        }
        field.value = value;
        field.dispatchEvent(new Event('change', {bubbles: true}));
        const form = field.closest('form');
        if (form) {
            markFormAsDirty(form);
        }
    }

    /** Draw everything. */
    render() {
        this.drawTimeline();
        this.drawRows();
        this.drawTagPanel();
        const end = action(this.root, 'markend');
        if (end) {
            end.disabled = this.pending === null;
        }
        action(this.root, 'preview').disabled = !this.find(this.selected);
        region(this.root, 'table').hidden = !this.markers.length;
        region(this.root, 'empty').hidden = this.markers.length > 0;
    }

    /** Draw the markers on the timeline. */
    drawTimeline() {
        const items = this.markers.map((marker) => ({
            id: marker.id,
            no: this.number(marker),
            start: marker.start,
            end: marker.end,
            point: this.config.point,
            label: this.label(marker),
            tag: this.tag(marker.tag),
        }));
        if (this.pending !== null) {
            items.push({
                id: PENDING,
                start: this.pending,
                end: Math.max(this.pending, this.player.time),
                label: fill(this.strings.startset, {time: format(this.pending)}),
                pending: true,
            });
        }
        this.timeline.setItems(items, this.selected);
    }

    /** Draw the tag choices of the selected marker. */
    drawTagPanel() {
        const panel = region(this.root, 'tagpanel');
        const marker = this.find(this.selected);
        if (!panel) {
            return;
        }
        panel.hidden = !marker;
        if (marker) {
            region(this.root, 'tagtitle').textContent = fill(this.strings.choosetag, {
                no: this.number(marker),
                time: this.timeText(marker),
            });
            panel.querySelectorAll('[data-qmtag-tag]').forEach((button) => {
                button.setAttribute('aria-pressed', String(Number(button.dataset.qmtagTag) === marker.tag));
            });
        }
    }

    /** Draw the table, keeping the rows and the focus. */
    drawRows() {
        const body = region(this.root, 'rows');
        this.rows.forEach((row, id) => {
            if (!this.find(id)) {
                row.element.remove();
                this.rows.delete(id);
            }
        });
        this.markers.forEach((marker) => {
            if (!this.rows.has(marker.id)) {
                this.rows.set(marker.id, this.createRow(marker));
            }
            this.updateRow(marker);
        });
        const elements = this.markers.map((marker) => this.rows.get(marker.id).element);
        if (elements.some((element, i) => body.children[i] !== element)) {
            const focused = document.activeElement;
            body.append(...elements);
            if (body.contains(focused)) {
                focused.focus();
            }
        }
    }

    /**
     * Create the table row of a marker.
     *
     * @param {Object} marker Marker.
     * @returns {Object} Row element and its fields.
     */
    createRow(marker) {
        const {id} = marker;
        const element = region(this.root, 'rowtemplate').content.firstElementChild.cloneNode(true);
        const fields = {};
        element.querySelectorAll('[data-qmtag-field]').forEach((field) => {
            fields[field.dataset.qmtagField] = field;
        });
        fields.select.addEventListener('click', () => {
            this.select(id);
            this.player.seek(this.find(id).start);
        });
        fields.preview.addEventListener('click', () => {
            this.select(id);
            this.preview(id);
        });
        fields.delete.addEventListener('click', () => this.remove(id));
        ['start', 'end'].forEach((edge) => {
            fields[edge]?.addEventListener('change', () => this.typeTime(id, edge));
            fields[edge]?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    // Enter would submit the quiz page.
                    e.preventDefault();
                    this.typeTime(id, edge);
                }
            });
        });
        fields.tag?.addEventListener('change', () => this.setTag(id, Number(fields.tag.value)));
        fields.note?.addEventListener('input', () => {
            this.find(id).note = fields.note.value;
            this.storeMarkers();
        });
        element.addEventListener('focusin', (e) => {
            if (e.target !== fields.delete && this.selected !== id && this.find(id)) {
                this.selected = id;
                this.render();
            }
        });
        return {element, fields};
    }

    /**
     * Bring the table row of a marker up to date.
     *
     * @param {Object} marker Marker.
     */
    updateRow(marker) {
        const {element, fields} = this.rows.get(marker.id);
        const no = this.number(marker);
        element.classList.toggle('qmtag-selected', marker.id === this.selected);
        fields.select.textContent = no;
        fields.select.setAttribute('aria-label', fill(this.strings.markerselect, {no}));
        fields.start.value = format(marker.start);
        fields.start.setAttribute('aria-label', fill(this.config.point ? this.strings.markertime : this.strings.markerstart, {no}));
        if (fields.end) {
            fields.end.value = format(marker.end);
            fields.end.setAttribute('aria-label', fill(this.strings.markerend, {no}));
        }
        if (fields.tag) {
            fields.tag.value = marker.tag;
            fields.tag.setAttribute('aria-label', fill(this.strings.markertag, {no}));
        }
        if (fields.note) {
            if (fields.note.value !== marker.note) {
                fields.note.value = marker.note;
            }
            fields.note.setAttribute('aria-label', fill(this.strings.markernote, {no}));
        }
        ['preview', 'delete'].forEach((name) => {
            const text = fill(this.strings['marker' + name], {no});
            fields[name].setAttribute('aria-label', text);
            fields[name].title = text;
        });
    }

    /**
     * Take over a typed time.
     *
     * @param {String} id Marker id.
     * @param {String} edge 'start' or 'end'.
     */
    typeTime(id, edge) {
        const marker = this.find(id);
        const typed = parse(this.rows.get(id).fields[edge].value);
        const time = typed === null ? null : clamp(tenth(typed), 0, this.player.duration || typed);
        const wrongorder = time !== null && !this.config.point
            && (edge === 'start' ? time >= marker.end : time <= marker.start);
        if (time === null || wrongorder) {
            this.updateRow(marker);
            announce(this.root, time === null ? this.strings.badtime : this.strings.tooshort);
            return;
        }
        if (time !== marker[edge]) {
            this.move(id, edge, time, true);
        }
    }
}

/**
 * Set up the marking tools of a question.
 *
 * @param {String} id Id of the player root.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (root && !root.dataset.qmtagReady) {
        root.dataset.qmtagReady = '1';
        new Marking(root);
    }
};
