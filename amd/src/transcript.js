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
 * Interactive transcript: lists the captions and moves the playhead when a line is chosen.
 *
 * @module     qtype_mediatag/transcript
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {format} from 'qtype_mediatag/timeutil';
import {region} from 'qtype_mediatag/dom';

/**
 * Plain text of a caption, without voice and style tags.
 *
 * @param {VTTCue} cue Caption.
 * @returns {String}
 */
const cueText = (cue) => (cue.getCueAsHTML ? cue.getCueAsHTML().textContent : cue.text).replace(/\s+/g, ' ').trim();

/**
 * Create the line of a caption.
 *
 * @param {VTTCue} cue Caption.
 * @param {Function} onSeek Called with the start time.
 * @returns {HTMLElement}
 */
const createLine = (cue, onSeek) => {
    const line = document.createElement('li');
    const button = document.createElement('button');
    const time = document.createElement('span');
    button.type = 'button';
    button.className = 'qmtag-cue';
    time.className = 'qmtag-cuetime';
    time.textContent = format(cue.startTime);
    button.append(time, ' ', cueText(cue));
    button.addEventListener('click', () => onSeek(cue.startTime));
    line.append(button);
    return line;
};

/**
 * Show the transcript once the captions have loaded.
 *
 * @param {HTMLElement} root Player root.
 * @param {HTMLTrackElement} track Captions of the media element.
 * @param {Function} onSeek Called with a time in seconds.
 */
export const init = (root, track, onSeek) => {
    const container = region(root, 'transcript');
    if (!container) {
        return;
    }
    const list = region(root, 'cues');

    const show = () => {
        const cues = Array.from(track.track.cues || []);
        const lines = cues.map((cue) => createLine(cue, onSeek));
        list.replaceChildren(...lines);
        container.hidden = !lines.length;
        track.track.addEventListener('cuechange', () => {
            const active = Array.from(track.track.activeCues || []);
            cues.forEach((cue, i) => {
                const current = active.includes(cue);
                lines[i].firstChild.classList.toggle('qmtag-current', current);
                if (current) {
                    // Scroll the list only, never the page.
                    list.scrollTop = lines[i].offsetTop - list.clientHeight / 3;
                }
            });
        });
    };

    if (track.readyState === HTMLTrackElement.LOADED) {
        show();
    } else {
        track.addEventListener('load', show, {once: true});
    }
};
