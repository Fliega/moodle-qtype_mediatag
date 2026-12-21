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
 * Playback of the recording: controls, shortcuts and the playback limits of a question.
 *
 * Limits are applied to the events of the media element, so media keys cannot get around them. They guide honest
 * students; the browser cannot stop someone who records the sound.
 *
 * @module     qtype_mediatag/player
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {clamp, format} from 'qtype_mediatag/timeutil';
import {action, announce, fill, region} from 'qtype_mediatag/dom';

/** @type {Number} Seconds a student can go back without starting a new play. */
const FREEBACK = 5;

/** @type {Number} Tolerance when comparing playback positions, in seconds. */
const TOLERANCE = 0.3;

/** @type {Object} Seconds moved by each control. */
const STEPS = {back: -1, forward: 1, stepback: -0.1, stepforward: 0.1};

/** @type {Object} Control for each shortcut key. */
const KEYS = {k: 'toggle', j: 'back', l: 'forward', ',': 'stepback', '.': 'stepforward'};

export default class Player {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Player root.
     * @param {Object} config Settings.
     * @param {Object} callbacks Optional functions: onTime(seconds), onDuration(seconds), onPlays(count).
     */
    constructor(root, config, callbacks = {}) {
        this.root = root;
        this.config = config;
        this.callbacks = callbacks;
        this.media = region(root, 'media');
        this.segment = null;
        // Plays used, whether one is in progress, how far it got, and how far any play got.
        this.state = {plays: 0, active: false, front: 0, heard: 0, time: 0};
        this.addMediaListeners();
        this.addControlListeners();
        if (this.media.error) {
            announce(root, config.strings.mediaerror);
        }
        this.showTime();
    }

    /**
     * Continue with the plays of an earlier page view.
     *
     * The response only holds the number of plays; the position is kept for the browser session, so that moving
     * between quiz pages does not cost a play.
     *
     * @param {Number} plays Plays stored with the response.
     */
    restore(plays) {
        let stored = null;
        try {
            stored = this.config.storagekey ? JSON.parse(sessionStorage.getItem(this.config.storagekey)) : null;
        } catch (e) {
            stored = null;
        }
        if (stored && stored.plays >= plays) {
            Object.assign(this.state, stored);
            this.seekWhenReady(stored.time);
        } else {
            this.state.plays = plays;
        }
        this.showPlays();
    }

    /** Remember the playback state for the next page view. */
    remember() {
        if (!this.config.storagekey) {
            return;
        }
        this.state.time = this.media.currentTime;
        try {
            sessionStorage.setItem(this.config.storagekey, JSON.stringify(this.state));
        } catch (e) {
            // Without storage, plays are still counted in the response.
            return;
        }
    }

    /**
     * Move to a position as soon as the media allows it.
     *
     * @param {Number} time Seconds.
     */
    seekWhenReady(time) {
        if (this.media.readyState > 0) {
            this.media.currentTime = time;
        } else {
            this.media.addEventListener('loadedmetadata', () => {
                this.media.currentTime = time;
            }, {once: true});
        }
    }

    /**
     * Length of the recording.
     *
     * @returns {Number} Seconds, 0 while unknown.
     */
    get duration() {
        if (this.config.duration > 0) {
            return this.config.duration;
        }
        return Number.isFinite(this.media.duration) ? this.media.duration : 0;
    }

    /**
     * Playback position.
     *
     * @returns {Number} Seconds.
     */
    get time() {
        return this.media.currentTime;
    }

    /** Listen to the media element. */
    addMediaListeners() {
        const media = this.media;
        media.addEventListener('loadedmetadata', () => {
            this.showTime();
            this.callbacks.onDuration?.(this.duration);
        });
        media.addEventListener('error', () => announce(this.root, this.config.strings.mediaerror));
        media.addEventListener('play', () => this.onPlay());
        media.addEventListener('pause', () => this.onPause());
        media.addEventListener('ended', () => {
            this.state.active = false;
            this.state.heard = Math.max(this.state.heard, this.duration, media.currentTime);
            this.remember();
        });
        media.addEventListener('seeking', () => this.onSeeking());
        media.addEventListener('timeupdate', () => this.onTime());
        media.addEventListener('ratechange', () => {
            if (this.config.lockspeed && media.playbackRate !== 1) {
                media.playbackRate = 1;
            }
        });
        window.addEventListener('pagehide', () => this.remember());
    }

    /** Listen to the buttons and menus. */
    addControlListeners() {
        ['toggle', ...Object.keys(STEPS)].forEach((name) => {
            action(this.root, name).addEventListener('click', () => this.run(name));
        });
        region(this.root, 'speed')?.addEventListener('change', (e) => {
            this.media.playbackRate = Number(e.target.value);
        });
        const track = this.media.querySelector('track');
        const captions = action(this.root, 'captions');
        if (track) {
            // Hidden captions still load, which the transcript needs.
            track.track.mode = captions ? 'showing' : 'hidden';
        }
        captions?.addEventListener('click', () => {
            const show = track.track.mode !== 'showing';
            track.track.mode = show ? 'showing' : 'hidden';
            captions.setAttribute('aria-pressed', String(show));
        });
    }

    /**
     * Run a playback control.
     *
     * @param {String} name Control name.
     */
    run(name) {
        if (name === 'toggle') {
            this.segment = null;
            this.toggle();
            return;
        }
        this.segment = null;
        if (Math.abs(STEPS[name]) < 1) {
            this.media.pause();
        }
        this.seek(this.media.currentTime + STEPS[name]);
    }

    /**
     * Handle a shortcut key.
     *
     * @param {String} key Key in lower case.
     * @returns {Boolean} Whether the key was used.
     */
    handleKey(key) {
        if (!Object.hasOwn(KEYS, key)) {
            return false;
        }
        this.run(KEYS[key]);
        return true;
    }

    /** Play or pause. */
    toggle() {
        if (this.media.paused) {
            if (this.media.ended || (this.duration > 0 && this.media.currentTime >= this.duration - 0.05)) {
                this.media.currentTime = 0;
            }
            this.play();
        } else {
            this.media.pause();
        }
    }

    /** Start playback; a file that cannot play reports its own error. */
    play() {
        if (!this.media.error) {
            this.media.play().catch(() => null);
        } else {
            announce(this.root, this.config.strings.mediaerror);
        }
    }

    /**
     * Move the playhead.
     *
     * @param {Number} time Seconds.
     */
    seek(time) {
        this.media.currentTime = clamp(time, 0, this.duration || 0);
        this.onTime();
    }

    /**
     * Play part of the recording.
     *
     * @param {Number} start Start in seconds.
     * @param {Number} end End in seconds.
     * @param {Boolean} loop Repeat until paused; ignored when plays are limited.
     */
    playSegment(start, end, loop = false) {
        const from = clamp(start, 0, this.duration);
        this.media.currentTime = from;
        this.segment = {start: from, end: Math.min(end, this.duration || end), loop: loop && !this.config.maxplays};
        this.play();
    }

    /**
     * Count a play when playback starts somewhere that needs one.
     *
     * @param {Number} time Position in seconds.
     * @returns {Boolean} Whether playback may go on.
     */
    charge(time) {
        const state = this.state;
        if (!this.config.maxplays) {
            return true;
        }
        if (state.active && time >= state.front - FREEBACK - TOLERANCE) {
            return true;
        }
        if (state.plays >= this.config.maxplays) {
            return false;
        }
        state.plays++;
        state.active = true;
        state.front = time;
        this.showPlays();
        this.remember();
        this.callbacks.onPlays?.(state.plays);
        return true;
    }

    /** Playback started, from a control or a media key. */
    onPlay() {
        if (!this.charge(this.media.currentTime)) {
            this.media.pause();
            announce(this.root, this.config.strings.noplays);
            return;
        }
        this.showPlaying(true);
        this.follow();
    }

    /** Playback stopped. */
    onPause() {
        this.showPlaying(false);
        this.onTime();
        this.remember();
    }

    /** The position jumped, from a control or a media key. */
    onSeeking() {
        const {media, state, config} = this;
        const limit = state.heard;
        if (config.noseekahead && state.heard < this.duration - TOLERANCE && media.currentTime > limit + TOLERANCE) {
            media.currentTime = limit;
            announce(this.root, config.strings.noskip);
        }
        if (!media.paused && !this.charge(media.currentTime)) {
            media.pause();
            announce(this.root, config.strings.noplays);
        }
    }

    /** Update the playhead on every frame while playing. */
    follow() {
        if (this.media.paused) {
            return;
        }
        this.onTime();
        window.requestAnimationFrame(() => this.follow());
    }

    /** The position changed. */
    onTime() {
        const {media, state} = this;
        const time = media.currentTime;
        if (!media.paused && !media.seeking) {
            state.front = Math.max(state.front, time);
            state.heard = Math.max(state.heard, time);
            if (this.segment && time >= this.segment.end) {
                this.endSegment();
            }
        }
        this.showTime();
        this.callbacks.onTime?.(media.currentTime);
    }

    /** The end of a segment was reached. */
    endSegment() {
        if (this.segment.loop) {
            this.media.currentTime = this.segment.start;
            return;
        }
        this.segment = null;
        this.media.pause();
    }

    /** Show the position and length. */
    showTime() {
        region(this.root, 'time').textContent = `${format(this.time)} / ${format(this.duration)}`;
    }

    /** Show the number of plays left. */
    showPlays() {
        const element = region(this.root, 'playsleft');
        if (element) {
            const max = this.config.maxplays;
            element.textContent = fill(this.config.strings.playsleft, {left: Math.max(0, max - this.state.plays), max});
        }
    }

    /**
     * Switch the play button.
     *
     * @param {Boolean} playing Whether the media is playing.
     */
    showPlaying(playing) {
        const button = action(this.root, 'toggle');
        const label = playing ? this.config.strings.pause : this.config.strings.play;
        region(this.root, 'playicon').hidden = playing;
        region(this.root, 'pauseicon').hidden = !playing;
        button.setAttribute('aria-label', label);
        button.title = `${label} (K)`;
    }
}
