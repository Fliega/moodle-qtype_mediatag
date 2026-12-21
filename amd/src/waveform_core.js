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
 * Waveform drawing and decoding.
 *
 * Only the question editor decodes media. Students get the stored peaks, so opening a question stays light.
 *
 * @module     qtype_mediatag/waveform_core
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {Number} Sample rate used for decoding; low, because only the loudness matters. */
const SAMPLERATE = 8000;

/**
 * Build the outline of a waveform in a 1000 by 100 box.
 *
 * @param {Number[]} peaks Loudness values from 0 to 255.
 * @returns {String} SVG path data.
 */
export const peaksToPath = (peaks) => {
    const step = 1000 / peaks.length;
    let top = '';
    let bottom = '';
    peaks.forEach((peak, i) => {
        const x = ((i + 0.5) * step).toFixed(1);
        const height = Math.max(1, peak / 255 * 48);
        top += `L${x} ${(50 - height).toFixed(1)}`;
        bottom = `L${x} ${(50 + height).toFixed(1)}` + bottom;
    });
    return `M0 50${top}L1000 50${bottom}Z`;
};

/**
 * Draw peaks, or a flat line without peaks.
 *
 * @param {SVGElement} svg Waveform element.
 * @param {Number[]|null} peaks Loudness values from 0 to 255.
 */
export const draw = (svg, peaks) => {
    svg.querySelector('path').setAttribute('d', peaks && peaks.length ? peaksToPath(peaks) : 'M0 50H1000');
    svg.classList.toggle('qmtag-flat', !(peaks && peaks.length));
};

/**
 * Reduce audio samples to a fixed number of peaks, scaled so that the loudest one is 255.
 *
 * @param {Float32Array[]} channels Samples of each channel.
 * @param {Number} points Number of peaks.
 * @returns {Number[]}
 */
export const samplesToPeaks = (channels, points) => {
    const length = channels[0].length;
    const count = Math.min(points, length);
    const peaks = new Array(count).fill(0);
    let loudest = 0;
    for (let i = 0; i < count; i++) {
        const from = Math.floor(i * length / count);
        const to = Math.floor((i + 1) * length / count);
        for (const samples of channels) {
            for (let j = from; j < to; j++) {
                peaks[i] = Math.max(peaks[i], Math.abs(samples[j]));
            }
        }
        loudest = Math.max(loudest, peaks[i]);
    }
    return peaks.map((peak) => (loudest > 0 ? Math.round(peak / loudest * 255) : 0));
};

/**
 * Download and decode a media file.
 *
 * @param {String} url File address.
 * @param {Number} maxbytes Largest file to decode.
 * @param {Number} points Number of peaks.
 * @returns {Promise<Number[]|null>} Peaks, or null when the file is too large.
 */
export const decode = async(url, maxbytes, points) => {
    const abort = new AbortController();
    const response = await fetch(url, {signal: abort.signal, credentials: 'same-origin'});
    if (!response.ok) {
        throw new Error('HTTP ' + response.status);
    }
    if (Number(response.headers.get('Content-Length')) > maxbytes) {
        abort.abort();
        return null;
    }
    const data = await response.arrayBuffer();
    if (data.byteLength > maxbytes) {
        return null;
    }
    const audio = await new OfflineAudioContext(1, 1, SAMPLERATE).decodeAudioData(data);
    const channels = [];
    for (let i = 0; i < audio.numberOfChannels; i++) {
        channels.push(audio.getChannelData(i));
    }
    return samplesToPeaks(channels, points);
};
