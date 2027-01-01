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
 * Play-and-mark editor of the question form.
 *
 * The form fields are the source of truth: the editor draws them and writes to them, and the server validates them. It also
 * fills in the length of the recording and the waveform.
 *
 * @module     qtype_mediatag/author_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {markFormAsDirty} from 'core_form/changechecker';
import {clamp, format, MINLENGTH, parse, tenth} from 'qtype_mediatag/timeutil';
import {action, announce, fill, isTyping, readConfig} from 'qtype_mediatag/dom';
import Player from 'qtype_mediatag/player';
import Timeline from 'qtype_mediatag/timeline';
import {init as initTranscript} from 'qtype_mediatag/transcript';
import {decode, draw} from 'qtype_mediatag/waveform_core';

/** @type {Number} Seconds played before and after an event in the preview. */
const MARGIN = 1;

/** @type {String} Interaction mode with single points in time. */
const POINTMODE = 'point_spot';

/** @type {String} Interaction mode without tags. */
const NOTAGSMODE = 'range_notags';

class Editor {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Editor root.
     */
    constructor(root) {
        this.root = root;
        this.form = root.closest('form');
        this.config = readConfig(root);
        this.strings = this.config.strings;
        this.selected = null;
        this.pending = null;
        this.mediaurl = null;
        this.timeline = null;
        this.player = new Player(root, this.config, {
            onTime: (time) => this.onTime(time),
            onDuration: (duration) => this.onDuration(duration),
        });
        this.timeline = new Timeline(root, this.config, {
            onSeek: (time) => this.player.seek(time),
            onSelect: (id) => this.select(Number(id)),
            onChange: (id, edge, time, final) => this.move(Number(id), edge, time, final),
        });
        this.addListeners();
        this.watchFile('media', (url, changed) => this.loadMedia(url, changed));
        this.watchFile('captions', (url) => this.loadCaptions(url));
        this.render();
        this.resume();
    }

    /**
     * Form field.
     *
     * @param {String} name Field name.
     * @param {Number|null} row Row for repeated fields.
     * @returns {HTMLInputElement|HTMLSelectElement|null}
     */
    field(name, row = null) {
        return this.form.elements.namedItem(row === null ? name : `${name}[${row}]`);
    }

    /**
     * Whether events are single points.
     *
     * @returns {Boolean}
     */
    get point() {
        return this.field('interactionmode').value === POINTMODE;
    }

    /** Listen to the buttons, the shortcuts and the form. */
    addListeners() {
        const actions = {
            markstart: () => this.markStart(),
            markend: () => this.markEnd(),
            preview: () => this.preview(),
            gotofields: () => this.goToFields(),
            remove: () => this.remove(),
        };
        Object.entries(actions).forEach(([name, run]) => action(this.root, name).addEventListener('click', run));
        this.root.addEventListener('keydown', (e) => this.onKey(e));
        this.form.addEventListener('change', (e) => {
            if (!this.root.contains(e.target)) {
                this.pending = this.point ? null : this.pending;
                this.render();
            }
        });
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
            o: () => !this.point && this.markEnd(),
            r: () => this.preview(),
            'delete': () => this.remove(),
        };
        if (Object.hasOwn(actions, key)) {
            actions[key]();
        } else if (/^[1-9]$/.test(key)) {
            this.setTag(Number(key));
        } else if (!this.player.handleKey(key)) {
            return;
        }
        e.preventDefault();
    }

    /**
     * Follow the file chosen in a file picker, which shows it as a link.
     *
     * @param {String} name File picker name.
     * @param {Function} onFile Called with the address and whether the teacher just chose the file.
     */
    watchFile(name, onFile) {
        const item = this.field(name)?.closest('.fitem, [data-groupname], .form-group');
        const display = item?.querySelector('.filepicker-filename');
        if (!display) {
            return;
        }
        let current = null;
        const check = (changed) => {
            const url = display.querySelector('a[href]')?.href || null;
            if (url && url !== current) {
                current = url;
                onFile(url, changed);
            }
        };
        check(false);
        new MutationObserver(() => check(true)).observe(display, {childList: true, subtree: true});
    }

    /**
     * Load a recording.
     *
     * @param {String} url File address.
     * @param {Boolean} changed Whether the teacher just chose the file.
     */
    loadMedia(url, changed) {
        this.mediaurl = url;
        this.root.hidden = false;
        if (changed) {
            this.field('waveform').value = '';
            this.field('mediaduration').value = '';
        }
        this.player.media.src = url;
        let peaks = null;
        try {
            peaks = JSON.parse(this.field('waveform').value || 'null');
        } catch (e) {
            peaks = null;
        }
        const svg = this.root.querySelector('.qmtag-waveform');
        draw(svg, peaks);
        if (!peaks) {
            this.drawWaveform(svg, url);
        }
    }

    /**
     * Decode the recording and store its waveform in the form.
     *
     * @param {SVGElement} svg Waveform element.
     * @param {String} url File address.
     * @returns {Promise<void>}
     */
    async drawWaveform(svg, url) {
        if (!this.config.waveformmaxbytes) {
            return;
        }
        announce(this.root, this.strings.waveformbusy);
        let message = this.strings.waveformready;
        try {
            const peaks = await decode(url, this.config.waveformmaxbytes, this.config.waveformpoints);
            if (url !== this.mediaurl) {
                // Another file was chosen in the meantime.
                return;
            }
            if (peaks) {
                this.field('waveform').value = JSON.stringify(peaks);
                draw(svg, peaks);
            } else {
                message = this.strings.waveformtoobig;
            }
        } catch (e) {
            message = this.strings.waveformfailed;
        }
        if (url === this.mediaurl) {
            announce(this.root, message);
        }
    }

    /**
     * Load captions and list them as a transcript.
     *
     * @param {String} url File address.
     */
    loadCaptions(url) {
        const media = this.player.media;
        media.querySelector('track')?.remove();
        const track = document.createElement('track');
        track.kind = 'captions';
        track.src = url;
        media.append(track);
        initTranscript(this.root, track, (time) => this.player.seek(time));
        track.track.mode = 'hidden';
    }

    /**
     * The length of the recording is known.
     *
     * @param {Number} duration Seconds.
     */
    onDuration(duration) {
        const field = this.field('mediaduration');
        if (duration > 0 && !(parse(field.value) > 0)) {
            field.value = duration.toFixed(3);
        }
        this.root.querySelector('.qmtag-media').classList.toggle('qmtag-soundonly', !this.player.media.videoWidth);
        this.timeline.setDuration(duration);
        this.render();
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
     * Number of event rows.
     *
     * @returns {Number}
     */
    get rowcount() {
        let count = 0;
        while (this.field('spanstart', count)) {
            count++;
        }
        return count;
    }

    /**
     * Read the event of a row.
     *
     * @param {Number} row Row.
     * @returns {Object|null} Event, or null for a row without usable times.
     */
    read(row) {
        const startfield = this.field('spanstart', row);
        const start = startfield ? parse(startfield.value) : null;
        const end = startfield ? parse(this.field('spanend', row).value) : null;
        if (start === null || (!this.point && (end === null || end <= start))) {
            return null;
        }
        return {
            row,
            start,
            end: this.point ? Math.max(start, end ?? start) : end,
            distractor: this.field('spantype', row).value === 'distractor',
            tag: Number(this.field('spantag', row).value),
            grace: parse(this.field('spangrace', row).value) || 0,
        };
    }

    /**
     * Tag typed in the tag rows.
     *
     * @param {Number} no Tag number.
     * @returns {Object|null}
     */
    tag(no) {
        const label = this.field('taglabel', no - 1)?.value.trim();
        if (!no || !label || this.field('interactionmode').value === NOTAGSMODE) {
            return null;
        }
        const colour = this.field('tagcolour', no - 1).value;
        return {
            label,
            colour,
            textcolour: this.config.colours[colour],
            iconpath: this.config.icons[this.field('tagicon', no - 1).value],
        };
    }

    /** Set the start of an event, or place a point event. */
    markStart() {
        const now = clamp(tenth(this.player.time), 0, this.player.duration);
        if (this.point) {
            this.add(now, now);
            return;
        }
        this.pending = now;
        announce(this.root, fill(this.strings.startset, {time: format(now)}));
        this.render();
    }

    /** Set the end of the event and write it to the form. */
    markEnd() {
        if (this.pending === null) {
            announce(this.root, this.strings.nostart);
            return;
        }
        const end = clamp(tenth(this.player.time), 0, this.player.duration);
        if (end < this.pending + MINLENGTH - 0.01) {
            announce(this.root, this.strings.tooshort);
            return;
        }
        const start = this.pending;
        this.pending = null;
        this.add(start, end);
    }

    /**
     * Write a new event to the first empty row.
     *
     * @param {Number} start Start in seconds.
     * @param {Number} end End in seconds.
     */
    add(start, end) {
        for (let row = 0; row < this.rowcount; row++) {
            if (!this.field('spanstart', row).value.trim() && !this.field('spanend', row).value.trim()) {
                this.write(row, start, end);
                this.selected = row;
                this.render();
                announce(this.root, this.label(this.read(row)));
                return;
            }
        }
        this.addRows(start, end);
    }

    /**
     * Ask the server for more event rows and add the event after the page has reloaded.
     *
     * @param {Number} start Start in seconds.
     * @param {Number} end End in seconds.
     */
    addRows(start, end) {
        sessionStorage.setItem(this.resumeKey(), JSON.stringify({start, end, time: this.player.time}));
        this.field('addspans').click();
    }

    /**
     * Storage key for an event that waits for more rows; the draft area is unique to this edit.
     *
     * @returns {String}
     */
    resumeKey() {
        return 'qtype_mediatag/editor/' + this.field('media').value;
    }

    /** Add the event that needed more rows. */
    resume() {
        const stored = sessionStorage.getItem(this.resumeKey());
        if (!stored) {
            return;
        }
        sessionStorage.removeItem(this.resumeKey());
        const {start, end, time} = JSON.parse(stored);
        this.add(start, end);
        this.player.seekWhenReady(time);
        this.root.scrollIntoView({block: 'center'});
        action(this.root, 'markstart').focus({preventScroll: true});
    }

    /**
     * Write the times of a row.
     *
     * @param {Number} row Row.
     * @param {Number} start Start in seconds.
     * @param {Number} end End in seconds.
     * @param {?String} edge 'start' or 'end' to write only this one.
     */
    write(row, start, end, edge = null) {
        if (edge !== 'end') {
            this.field('spanstart', row).value = format(start);
        }
        if (edge !== 'start') {
            this.field('spanend', row).value = this.point && end <= start ? '' : format(end);
        }
        markFormAsDirty(this.form);
    }

    /**
     * Select an event.
     *
     * @param {Number} row Row.
     */
    select(row) {
        if (this.selected !== row) {
            this.selected = row;
            this.render();
            announce(this.root, this.label(this.read(row)));
        }
    }

    /**
     * Move one edge of an event.
     *
     * @param {Number} row Row.
     * @param {String} edge 'start' or 'end'.
     * @param {Number} time Seconds.
     * @param {Boolean} final False while dragging.
     */
    move(row, edge, time, final) {
        const event = this.read(row);
        if (!event) {
            return;
        }
        // A point event moves as a whole.
        const point = this.point && event.end <= event.start;
        const start = edge === 'start' ? time : event.start;
        const end = edge === 'end' ? time : event.end;
        // Only what was moved: the other end may be more exact than the tenths of a second of the timeline.
        if (time !== event[edge]) {
            this.write(row, start, point ? time : end, point ? null : edge);
        }
        this.drawTimeline();
        if (final) {
            announce(this.root, this.label(this.read(row)));
        }
    }

    /** Play the selected event with a little context. */
    preview() {
        const event = this.selected === null ? null : this.read(this.selected);
        if (event) {
            this.player.playSegment(event.start - MARGIN, event.end + MARGIN, true);
        }
    }

    /**
     * Choose the expected tag of the selected event.
     *
     * @param {Number} no Tag number.
     */
    setTag(no) {
        const event = this.selected === null ? null : this.read(this.selected);
        if (!event) {
            return;
        }
        const tag = this.tag(no);
        if (!tag) {
            announce(this.root, fill(this.strings.notag, {no: this.selected + 1}));
            return;
        }
        this.field('spantag', this.selected).value = no;
        markFormAsDirty(this.form);
        this.render();
        announce(this.root, fill(this.strings.tagset, {no: this.selected + 1, tag: tag.label}));
    }

    /** Move the focus to the fields of the selected event. */
    goToFields() {
        const field = this.field('spantype', this.selected);
        field.focus({preventScroll: true});
        field.scrollIntoView({block: 'center'});
    }

    /** Empty the row of the selected event. */
    remove() {
        const row = this.selected;
        if (row === null || !this.read(row)) {
            return;
        }
        ['spanstart', 'spanend', 'spanfeedback'].forEach((name) => {
            this.field(name, row).value = '';
        });
        this.field('spantype', row).value = 'target';
        this.field('spantag', row).value = '0';
        markFormAsDirty(this.form);
        this.selected = null;
        this.render();
        announce(this.root, fill(this.strings.eventdeleted, {no: row + 1}));
        action(this.root, 'markstart').focus();
    }

    /**
     * Description of an event.
     *
     * @param {Object} event Event.
     * @returns {String}
     */
    label(event) {
        const time = event.end <= event.start ? format(event.start)
            : fill(this.strings.range, {start: format(event.start), end: format(event.end)});
        return fill(event.distractor ? this.strings.distractor : this.strings.target, {no: event.row + 1, time});
    }

    /** Draw everything. */
    render() {
        if (this.selected !== null && !this.read(this.selected)) {
            this.selected = null;
        }
        this.drawTimeline();
        action(this.root, 'markend').hidden = this.point;
        action(this.root, 'markend').disabled = this.pending === null;
        ['preview', 'gotofields', 'remove'].forEach((name) => {
            action(this.root, name).disabled = this.selected === null;
        });
    }

    /** Draw the events on the timeline. */
    drawTimeline() {
        const items = [];
        for (let row = 0; row < this.rowcount; row++) {
            const event = this.read(row);
            if (event) {
                items.push({
                    ...event,
                    id: String(row),
                    no: row + 1,
                    point: this.point && event.end <= event.start,
                    label: this.label(event),
                    tag: this.tag(event.tag),
                });
            }
        }
        if (this.pending !== null) {
            items.push({
                id: 'pending',
                start: this.pending,
                end: Math.max(this.pending, this.player.time),
                label: fill(this.strings.startset, {time: format(this.pending)}),
                pending: true,
            });
        }
        this.timeline.setItems(items, this.selected === null ? null : String(this.selected));
    }
}

/**
 * Set up the editor.
 *
 * @param {String} id Id of the editor root.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (root && !root.dataset.qmtagReady) {
        root.dataset.qmtagReady = '1';
        new Editor(root);
    }
};
