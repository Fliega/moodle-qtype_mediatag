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
 * Review screen: plays the part of the recording that belongs to a marker or to an event of the answer key.
 *
 * @module     qtype_mediatag/review
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readConfig, isTyping} from 'qtype_mediatag/dom';
import Player from 'qtype_mediatag/player';
import Timeline from 'qtype_mediatag/timeline';
import {init as initTranscript} from 'qtype_mediatag/transcript';
import {draw} from 'qtype_mediatag/waveform_core';

/** @type {Number} Seconds played before and after a marker. */
const MARGIN = 1;

/**
 * Set up a read-only player.
 *
 * @param {String} id Id of the player root.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root || root.dataset.qmtagReady) {
        return;
    }
    root.dataset.qmtagReady = '1';
    const config = readConfig(root);
    const player = new Player(root, config, {
        onTime: (time) => timeline.setTime(time),
        onDuration: (duration) => timeline.setDuration(duration),
    });
    const timeline = new Timeline(root, config, {onSeek: (time) => player.seek(time)});
    timeline.setDuration(player.duration);
    player.restore(0);
    draw(root.querySelector('.qmtag-waveform'), config.waveform);
    const track = player.media.querySelector('track');
    if (track) {
        initTranscript(root, track, (time) => player.seek(time));
    }

    root.addEventListener('click', (e) => {
        const button = e.target.closest('[data-qmtag-start]');
        if (button) {
            player.playSegment(Number(button.dataset.qmtagStart) - MARGIN, Number(button.dataset.qmtagEnd) + MARGIN);
        }
    });
    root.addEventListener('keydown', (e) => {
        if (!e.ctrlKey && !e.altKey && !e.metaKey && !isTyping(e.target) && player.handleKey(e.key.toLowerCase())) {
            e.preventDefault();
        }
    });
};
