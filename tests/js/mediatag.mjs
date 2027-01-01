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
 * A question on the page of a quiz and the editor in the form, with a recording that the tests can drive.
 *
 * @module     qtype_mediatag/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, page, send, settle, template, text} from './kit/moodle.mjs';

/** Texts that the server sends along with the settings, see classes/output/js_config.php. */
const strings = () => {
    const marker = {no: '{no}', time: '{time}', tag: '{tag}', duration: '{duration}', start: '{start}', end: '{end}', left: '{left}', max: '{max}'};
    const one = {markerstart: 'no', markerend: 'no', markertime: 'no', markertag: 'no', markernote: 'no', markerselect: 'no', markerpreview: 'no', markerdelete: 'no',
        deleted: 'no', startset: 'time', toomany: 'max', eventdeleted: 'no', notag: 'no'};
    return {
        ...Object.fromEntries(['time', 'range', 'marker', 'markernotag', 'markerstart', 'markerend', 'markertime', 'markertag', 'markernote', 'markerselect', 'markerpreview',
            'markerdelete', 'choosetag', 'deleted', 'startset', 'nostart', 'tooshort', 'badtime', 'toomany', 'playsleft', 'noplays', 'noskip', 'mediaerror', 'target',
            'distractor', 'eventdeleted', 'tagset', 'notag', 'waveformbusy', 'waveformready', 'waveformtoobig', 'waveformfailed']
            .map((name) => [name, text('js' + name, undefined, name in one ? `{${one[name]}}` : marker)])),
        play: text('play'), pause: text('pause'),
    };
};

const TAGS = [
    {no: 1, label: 'Hesitation', colour: '#0072B2', textcolour: '#FFFFFF', iconpath: 'M0 0', hotkey: 1},
    {no: 2, label: 'p<0.05 & <img src=x onerror=alert(1)>', colour: '#E69F00', textcolour: '#000000', iconpath: 'M0 0', hotkey: 2},
];

/** Gives the audio element of the page what a browser has: a position, a length and the events of moving it. */
const recording = (media, length) => {
    let now = 0;
    // The player redraws in every frame while it plays. Here "run" moves the time instead.
    window.requestAnimationFrame = () => 0;
    Object.defineProperty(media, 'currentTime', {
        configurable: true, get: () => now, set(value) {
            now = value;
            send(media, 'seeking');
        },
    });
    Object.assign(media, {paused: true, ended: false, seeking: false, readyState: 1, duration: length, playbackRate: 1});
    return {
        media,
        /** The recording runs for some seconds. Nothing happens while it is paused. */
        run(seconds) {
            for (let i = 0; i < Math.round(seconds * 10) && !media.paused; i++) {
                now += 0.1;
                send(media, 'timeupdate');
            }
        },
        /** The position is moved without a control of the question. */
        jump(time) {
            media.currentTime = time;
        },
    };
};

const control = (root, length) => {
    const region = (name) => root.querySelector(`[data-qmtag-region="${name}"]`);
    const action = (name) => root.querySelector(`[data-qmtag-action="${name}"]`);
    return {
        /** "field" looks in the table: the handles on the timeline have the same names. */
        root, region, action, ...recording(region('media'), length),
        press: (name) => action(name).click(),
        field: (label) => region('table').querySelector(`[aria-label="${label}"]`),
        says: () => region('status').textContent,
        /** Markers in the hidden field, each as [start, end, tag, note]. */
        answer: () => (region('markers').value ? JSON.parse(region('markers').value).map(({start, end, tag, note}) => [start, end, tag, note]) : []),
        tag: (no) => root.querySelector(`[data-qmtag-tag="${no}"]`).click(),
    };
};

/**
 * Opens an attempt.
 *
 * @param {Object} [config] Settings that differ from the usual ones
 * @param {Object} [more] Stored markers and plays, the number of questions, and what the browser has kept
 * @returns {Promise<Object|Object[]>}
 */
export const attempt = async(config = {}, {markers = [], plays = 0, count = 1, kept = {}} = {}) => {
    const settings = {
        point: false, usetags: true, usenotes: false, duration: 60, maxmarkers: 20, maxplays: 0, lockspeed: false, noseekahead: false, storagekey: 'mediatag/1/1', waveform: null,
        tags: TAGS, strings: strings(), ...config,
    };
    const ids = Array.from({length: count}, (unused, i) => `q1:${i + 1}_qmtag`);
    page(`<form id="responseform">${ids.map((id, i) => template('player', {
        id, config: JSON.stringify(settings), readonly: false, point: settings.point, usetags: settings.usetags, usenotes: settings.usenotes, requirenotes: false, maxnotelength: 2000,
        tags: settings.tags, markersname: `q1:${i + 1}_markers`, markers: markers.length ? JSON.stringify(markers) : '', playsname: `q1:${i + 1}_plays`, plays, isvideo: false, src: 'tones.wav',
        captionssrc: '', showtranscript: false, showspeed: !settings.lockspeed, showplays: settings.maxplays > 0, lang: 'en',
    })).join('')}</form>`);
    Object.entries(kept).forEach(([name, value]) => sessionStorage.setItem(name, JSON.stringify(value)));
    const shown = ids.map((id) => control(document.getElementById(id), settings.duration));
    const {init} = await load('student_mediatag');
    ids.forEach((id) => init(id));
    await settle();
    return count === 1 ? shown[0] : shown;
};

/**
 * Opens the editing form with a recording of 60 seconds.
 *
 * @param {Object} [values] Values of the fields
 * @returns {Promise<Object>}
 */
export const editor = async(values = {}) => {
    const fields = {
        interactionmode: 'range_tag', media: '77', mediaduration: '60', waveform: '[1,2,3,4,5,6,7,8,9,10]', addspans: '',
        ...Object.fromEntries([0, 1].flatMap((i) => [[`taglabel[${i}]`, TAGS[i].label], [`tagcolour[${i}]`, '#0072B2'], [`tagicon[${i}]`, 'circle'], [`spantype[${i}]`, 'target'],
            [`spanstart[${i}]`, ''], [`spanend[${i}]`, ''], [`spangrace[${i}]`, '0'], [`spantag[${i}]`, '0'], [`spanfeedback[${i}]`, '']])), ...values,
    };
    const settings = {duration: 0, waveformmaxbytes: 1000, waveformpoints: 10, colours: {'#0072B2': '#FFFFFF'}, icons: {circle: 'M0 0'}, strings: strings()};
    page(`<form>${Object.keys(fields).map((name) => `<input type="${name === 'addspans' ? 'button' : 'text'}" name="${name}">`).join('')}${
        template('author_editor', {id: 'qmtag-editor', config: JSON.stringify(settings), isvideo: true, showtranscript: true, showspeed: true})}</form>`);
    const {elements} = document.querySelector('form');
    Object.entries(fields).forEach(([name, value]) => {
        elements.namedItem(name).value = value;
    });
    const shown = control(document.getElementById('qmtag-editor'), 60);
    (await load('author_mediatag')).init('qmtag-editor');
    send(shown.media, 'loadedmetadata');
    await settle();
    return {...shown, value: (name) => elements.namedItem(name).value, input: (name) => elements.namedItem(name)};
};

/** Drags a handle of the timeline, which is 600 pixels wide for 60 seconds. */
export const drag = (shown, label, ...seconds) => {
    shown.region('timeline').box = {width: 600, height: 60, left: 0, top: 0};
    const handle = [...shown.region('lane').querySelectorAll('.qmtag-handle')].find((one) => one.getAttribute('aria-label') === label);
    send(handle, 'pointerdown', {button: 0, pointerId: 1});
    seconds.forEach((time) => send(handle, 'pointermove', {pointerId: 1, clientX: time * 10}));
    send(handle, 'lostpointercapture', {pointerId: 1});
};
