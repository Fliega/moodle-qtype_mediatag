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
 * The editor above the list of events in the editing form.
 *
 * @module     qtype_mediatag/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, key} from './kit/moodle.mjs';
import {drag, editor} from './mediatag.mjs';

test('a marked range goes into the first empty row', async() => {
    const form = await editor({'spanstart[0]': '00:14.123', 'spanend[0]': '00:19.877'});
    form.jump(30);
    form.press('markstart');
    form.jump(32.54);
    form.press('markend');
    assert.deepEqual([form.value('spanstart[1]'), form.value('spanend[1]')], ['00:30.0', '00:32.5']);
    assert.equal(form.value('spanstart[0]'), '00:14.123');
    key(form.region('scrubber'), '1');
    assert.equal(form.value('spantag[1]'), '1');
});

test('dragging one end leaves the exact time of the other end alone', async() => {
    const form = await editor({'spanstart[0]': '00:14.123', 'spanend[0]': '00:19.877'});
    drag(form, 'Start of marker 1', 15);
    assert.deepEqual([form.value('spanstart[0]'), form.value('spanend[0]')], ['00:15.0', '00:19.877']);
});

test('a click on a handle without moving it changes nothing', async() => {
    const form = await editor({'spanstart[0]': '00:14.123', 'spanend[0]': '00:19.877'});
    drag(form, 'End of marker 1');
    assert.deepEqual([form.value('spanstart[0]'), form.value('spanend[0]')], ['00:14.123', '00:19.877']);
});

test('a point event moves as a whole and keeps its end empty', async() => {
    const form = await editor({interactionmode: 'point_spot', 'spanstart[0]': '5,25'});
    drag(form, 'Time of marker 1', 8);
    assert.deepEqual([form.value('spanstart[0]'), form.value('spanend[0]')], ['00:08.0', '']);
});

test('with all rows in use the form is asked for more, and the event waits for them', async() => {
    const form = await editor({'spanstart[0]': '1', 'spanend[0]': '2', 'spanstart[1]': '3', 'spanend[1]': '4'});
    let asked = 0;
    form.input('addspans').addEventListener('click', () => asked++);
    form.press('markstart');
    form.jump(5);
    form.press('markend');
    assert.equal(asked, 1);
    assert.deepEqual(JSON.parse(sessionStorage.getItem('qtype_mediatag/editor/77')), {start: 0, end: 5, time: 5});
});

test('deleting an event empties its row, also the feedback', async() => {
    const form = await editor({'spanstart[0]': '1', 'spanend[0]': '2', 'spanfeedback[0]': 'Too fast', 'spantag[0]': '1'});
    form.region('lane').querySelector('.qmtag-block').click();
    form.press('remove');
    assert.deepEqual(['spanstart[0]', 'spanend[0]', 'spanfeedback[0]', 'spantag[0]'].map((name) => form.value(name)), ['', '', '', '0']);
});

test('a label with signs is shown as text, and a tag without a label is refused with a message', async() => {
    const form = await editor({'spanstart[0]': '1', 'spanend[0]': '2'});
    form.region('lane').querySelector('.qmtag-block').click();
    key(form.region('scrubber'), '2');
    assert.match(form.says(), /p<0\.05 & <img src=x/);
    assert.equal(form.root.querySelectorAll('img').length, 0);
    choose(form.input('taglabel[0]'), '');
    key(form.region('scrubber'), '1');
    assert.equal(form.value('spantag[0]'), '2');
});
