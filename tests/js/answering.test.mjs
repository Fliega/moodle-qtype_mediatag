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
 * Marking events in a recording, as a student.
 *
 * @module     qtype_mediatag/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, key, seen, send, type} from './kit/moodle.mjs';
import {attempt, drag} from './mediatag.mjs';

test('a marker is set while the recording plays, gets a tag and lands in the answer', async() => {
    const q = await attempt();
    q.press('toggle');
    q.run(3);
    q.press('markstart');
    q.run(2.5);
    q.press('markend');
    assert.deepEqual(q.answer(), [[3, 5.5, 0, '']]);
    assert.match(q.says(), /00:03\.0/);
    q.tag(1);
    assert.deepEqual(q.answer(), [[3, 5.5, 1, '']]);
    assert.equal(q.region('table').hidden, false);
    assert.ok(seen.changed.length, 'The quiz does not know about the change and would leave the page without a warning.');
});

test('the same with the keyboard, and letters typed in a field are no shortcuts', async() => {
    const q = await attempt({usenotes: true});
    const scrubber = q.region('scrubber');
    ['i', 'l', 'l', 'o', '2'].forEach((name) => key(scrubber, name));
    assert.deepEqual(q.answer(), [[0, 2, 2, '']]);
    const note = q.field('Observation for marker 1');
    assert.ok(document.activeElement === note, 'After the tag the observation is next.');
    key(note, 'i');
    key(note, 'Delete');
    type(note, 'Rate <90 & "slow"');
    assert.deepEqual(q.answer(), [[0, 2, 2, 'Rate <90 & "slow"']]);
    key(scrubber, 'i', {ctrlKey: true});
    assert.ok(q.action('markend').disabled, 'Ctrl+I belongs to the browser.');
});

test('a tag number that does not exist changes nothing', async() => {
    const q = await attempt({}, {markers: [{start: 1, end: 2, tag: 1, note: ''}]});
    q.field('Select marker 1').click();
    key(q.region('scrubber'), '7');
    assert.equal(q.region('markers').value, '[{"start":1,"end":2,"tag":1,"note":""}]');
});

test('labels with signs are text, not markup', async() => {
    const q = await attempt({}, {markers: [{start: 1, end: 2, tag: 2, note: ''}]});
    assert.equal(q.root.querySelectorAll('img').length, 0);
    assert.match(q.region('lane').querySelector('.qmtag-item').getAttribute('aria-label'), /p<0\.05 & <img src=x/);
});

test('times typed with a comma, out of range or as nonsense', async() => {
    const q = await attempt({}, {markers: [{start: 14.2, end: 19.8, tag: 1, note: ''}]});
    const start = () => q.field('Start of marker 1');
    choose(start(), '14,5');
    assert.deepEqual(q.answer(), [[14.5, 19.8, 1, '']]);
    choose(start(), 'about 3');
    assert.equal(start().value, '00:14.5');
    assert.ok(q.says().length);
    choose(start(), '30');
    assert.equal(start().value, '00:14.5', 'The start may not pass the end.');
    choose(q.field('End of marker 1'), '99:00');
    assert.deepEqual(q.answer(), [[14.5, 60, 1, '']]);
});

test('markers stay in order, and a marker that moves keeps its tag', async() => {
    const q = await attempt({}, {markers: [{start: 1, end: 2, tag: 1, note: ''}, {start: 5, end: 6, tag: 2, note: ''}]});
    choose(q.field('End of marker 1'), '12');
    choose(q.field('Start of marker 1'), '10');
    assert.deepEqual(q.answer(), [[5, 6, 2, ''], [10, 12, 1, '']]);
});

test('deleting all markers empties the answer, and the focus goes to something useful', async() => {
    const q = await attempt({}, {markers: [{start: 1, end: 2, tag: 1, note: ''}, {start: 5, end: 6, tag: 2, note: ''}]});
    q.field('Delete marker 2').click();
    assert.ok(document.activeElement === q.field('Select marker 1'));
    q.field('Delete marker 1').click();
    assert.equal(q.region('markers').value, '');
    assert.equal(q.region('empty').hidden, false);
    assert.ok(document.activeElement === q.action('markstart'));
});

test('the largest number of markers is a limit with a message', async() => {
    const q = await attempt({point: true, maxmarkers: 2});
    for (const time of [1, 2, 3]) {
        q.jump(time);
        q.press('markstart');
    }
    assert.deepEqual(q.answer().map(([start]) => start), [1, 2]);
    assert.match(q.says(), /2/);
});

test('a handle on the timeline is dragged and never passes the other end', async() => {
    const q = await attempt({}, {markers: [{start: 10, end: 20, tag: 1, note: ''}]});
    drag(q, 'Start of marker 1', 12, 15.04);
    assert.deepEqual(q.answer(), [[15, 20, 1, '']]);
    drag(q, 'Start of marker 1', 40);
    assert.deepEqual(q.answer(), [[19.9, 20, 1, '']]);
    key([...q.region('lane').querySelectorAll('.qmtag-handle')][1], 'ArrowRight', {shiftKey: true});
    assert.deepEqual(q.answer(), [[19.9, 21, 1, '']]);
});

test('two questions on one page do not touch each other', async() => {
    const [first, second] = await attempt({point: true}, {count: 2});
    first.jump(4);
    key(first.region('scrubber'), 'i');
    assert.deepEqual(first.answer(), [[4, 4, 0, '']]);
    assert.deepEqual(second.answer(), []);
});

test('the number of plays: going back a little is free, a new start costs one, the last one stops', async() => {
    const q = await attempt({maxplays: 2});
    q.press('toggle');
    assert.equal(q.region('plays').value, '1');
    q.run(10);
    q.press('toggle');
    q.jump(6);
    q.press('toggle');
    assert.equal(q.region('plays').value, '1');
    q.press('toggle');
    q.jump(0);
    q.press('toggle');
    assert.equal(q.region('plays').value, '2');
    q.run(20);
    q.press('toggle');
    q.jump(0);
    q.press('toggle');
    assert.ok(q.media.paused);
    assert.equal(q.region('plays').value, '2');
    assert.match(q.region('playsleft').textContent, /0/);
    q.press('markstart');
    assert.equal(q.action('markend').disabled, false, 'Marking goes on without plays.');
});

test('a reload does not give plays back, whatever the browser has kept', async() => {
    const q = await attempt({maxplays: 2}, {plays: 2});
    q.press('toggle');
    assert.ok(q.media.paused);
    const older = await attempt({maxplays: 2}, {plays: 2, kept: {'mediatag/1/1': {plays: 0, active: true, front: 0, heard: 0, time: 0}}});
    older.press('toggle');
    assert.ok(older.media.paused, 'An older copy in the browser counts less than the number on the server.');
});

test('the first play cannot be skipped, and after it every place can be reached', async() => {
    const q = await attempt({noseekahead: true});
    q.jump(30);
    assert.equal(q.media.currentTime, 0);
    assert.ok(q.says().length);
    q.press('toggle');
    q.run(5);
    q.jump(3);
    assert.equal(q.media.currentTime, 3);
    send(q.media, 'ended');
    q.jump(50);
    assert.equal(q.media.currentTime, 50);
});

test('the speed stays normal where it is locked, also from the menu of the browser', async() => {
    const q = await attempt({lockspeed: true});
    q.media.playbackRate = 2;
    send(q.media, 'ratechange');
    assert.equal(q.media.playbackRate, 1);
});

test('a recording that cannot be loaded says so, and markers are kept', async() => {
    const q = await attempt({}, {markers: [{start: 1, end: 2, tag: 1, note: ''}]});
    q.media.error = {code: 4};
    send(q.media, 'error');
    const message = q.says();
    assert.ok(message.length);
    q.press('toggle');
    assert.equal(q.says(), message);
    assert.ok(q.media.paused);
    assert.equal(q.answer().length, 1);
});
