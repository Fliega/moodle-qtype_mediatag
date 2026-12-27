# Media annotation question type for Moodle

A question type for timing and spotting tasks in audio and video. Students play a recording, mark the moments or time
ranges in which events happen, tag each one and, if asked, write an observation.

[![CI](https://github.com/Fliega/moodle-qtype_mediatag/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-qtype_mediatag/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-qtype_mediatag?include_prereleases&label=release)](https://github.com/Fliega/moodle-qtype_mediatag/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Grading](#grading) · [Compatibility](#compatibility) · [Quality](#quality) · [Installation](#installation) ·
[Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![Student player with the waveform, two tagged markers and the marker table](docs/screenshots/player.svg)

## Overview

Media annotation assesses whether students notice events in a recording and place them correctly in time. Moodle grades
the markers on the server against the target events of the teacher, with allowances for reaction time and partial credit.
Written observations can be graded by the teacher in addition.

Typical uses are language learning (pronunciation or grammar errors), music theory (chord changes), clinical interviews
and OSCE reviews, classroom observation in teacher education, sports officiating, hazard perception and film analysis.

## Features

### Tasks and grading

- Four interaction modes: range and tag, point events, ranges without tags, and annotate, tag and critique
- Four grading methods: temporal overlap (t-IoU), point proximity, K of N, and hybrid automatic and teacher grading
- Grace buffers and weights per event, and partial credit for the right moment with the wrong tag
- Penalty for stray markers, and distractor events with their own feedback

### Player

- Timeline with waveform and draggable markers, and a table for typing exact times
- Interactive transcript from WebVTT captions, if enabled in the question
- Playback limits: number of plays, locked playback speed, and no skipping ahead during the first play
- Review with the markers of the student and the answer key on two tracks. Selecting a marker or event plays that part of
  the recording.

### Authoring

- Play-and-mark editor for setting events while listening
- Tag presets for the site and for course categories
- Media and captions stored with the question, included in course backups and Moodle XML import and export

## Screenshots

The images are drawings of the interface, not screen captures.

**Review with the student track and the answer key**

![Review with the student track and the answer key](docs/screenshots/review.svg)

**Play-and-mark editor**

![Play-and-mark editor above the event rows](docs/screenshots/editor.svg)

## Compatibility

| | |
| --- | --- |
| Component | `qtype_mediatag` |
| Install path | `question/type/mediatag` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.2 (stable) |
| Dependencies | None |

The browser has to support the format of the uploaded recording. MP3, MP4 (H.264) and WebM play in all current browsers.

## Quality

| What | How much, version 1.0.2 |
| --- | --- |
| Unit tests | 116 tests with 694 checks, on Moodle 4.5 (PostgreSQL) and 5.3 (PostgreSQL, MariaDB) |
| Browser tests | 8 scenarios with 129 steps in Chrome on Moodle 5.3 |
| Trial with realistic data | 300 students, 9 questions of all modes, two quizzes with about 300 attempts each: marks, reports, regrading, backup and two restores, copy, course reset and deletion of personal data |
| Update | Update from 1.0.1 with 298 attempts per quiz: marks and texts compared before and after, no mark changed, only cut observations became whole |
| Security | Tag presets, editing forms, reports and manual grading opened with different roles; broken, invented and very large answers sent to the site |

Not tested: Safari, video files longer than a minute, screen readers in this version, and more than 300 students at the
same moment. The figures do not replace a trial on your own site. The [test
plan](https://github.com/Fliega/moodle-qtype_mediatag/blob/main/docs/TEST_PLAN.md) describes all cases, the test data
and the measured times.

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-qtype_mediatag/releases) and upload it
   under *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to `question/type/mediatag`
   (`public/question/type/mediatag` in Moodle 5.1 and later).
2. Open *Site administration > Notifications* and complete the installation.
3. Optional: adjust the defaults for new questions, see [Configuration](#configuration).

To uninstall the plugin, delete all media annotation questions and then use *Site administration > Plugins > Plugins
overview*. The question type can be disabled without uninstalling it under *Site administration > Plugins > Question
types > Manage question types*.

## Configuration

*Site administration > Plugins > Question types > Media annotation*. Existing questions keep their own values.

| Setting | Default | Purpose |
| --- | --- | --- |
| Minimum overlap for a match | 0.5 | Smallest temporal overlap at which a range counts as a match |
| Credit with a wrong tag | 0.5 | Share of the credit for the right place with the wrong tag |
| False-positive penalty | 0.25 | Cost of a marker that matches no target, as a share of the average target weight |
| Full-credit window | 1 second | Distance within which a point earns full credit |
| Zero-credit window | 3 seconds | Distance from which a point earns nothing |
| Maximum markers | 20 | Largest number of markers per response (up to 100) |
| Largest file decoded for the waveform | 50 MB | Larger files are shown without a waveform. 0 turns decoding off. |

## Usage

### Writing a question

The author uploads the recording and, optionally, WebVTT captions. The play-and-mark editor appears above the event rows.
While the recording plays, I and O mark the start and end of an event, its edges can be dragged, and the keys 1 to 9
choose the expected tag. The editor fills in the media length and draws the waveform once, so the browsers of students
do not decode the recording.

### Answering a question

Students mark events on the timeline below the player: *Set start* and *Set end* for ranges, *Drop a pin here* for
points. Markers can be dragged on the timeline or typed in the table (MM:SS.d or seconds). The following shortcuts apply
while the focus is in the player:

| Key | Action |
| --- | --- |
| K | Play or pause |
| J / L | Back or forward 1 second |
| , / . | Back or forward 0.1 seconds |
| I / O | Set the start and the end (I drops a pin in point mode) |
| R | Play the selected marker |
| 1 to 9 | Choose a tag for the selected marker |
| Delete | Delete the selected marker |

### Tag presets

Tag presets are reusable tag sets, for example *Phonetic errors* or *Clinical communication*. Site presets are managed
under *Site administration > Plugins > Question types > Media annotation tag presets (site)*, category presets in the
*More* menu of the category (*Media annotation tag presets*). In the question editor, teachers copy the tags of a preset
into the question or save the tags of the question as a new preset. Presets are copies: changing or deleting one never
changes existing questions. Presets of a deleted category are removed with it.

## Grading

| Method | Modes | Score per event |
| --- | --- | --- |
| Temporal overlap (t-IoU) | Ranges | Overlap divided by union, after boundaries within the grace buffer of the event snap to it. Below the minimum overlap, the marker does not count. Optionally, every match earns full credit. |
| Point proximity | Points | Full credit inside the full-credit window, falling linearly to nothing at the zero-credit window. The grace buffer of the event is added to both. |
| K of N | All | Full marks once K events are identified with the right tag, otherwise identified / K. Each stray marker takes off the false-positive penalty / K. |
| Hybrid | Critique | t-IoU for placement and tags, scaled by the automatic share, as a suggested mark. The teacher adds the mark for the observations. |

Markers and events are paired one to one, best fit first. Except for K of N, the question mark is
`(sum of weight x score x tag factor - stray markers x penalty x average weight) / sum of weights`, kept between 0 and 1.
The tag factor is 1 for the right tag and the wrong-tag credit otherwise. Markers on distractors count as stray markers.

## Capabilities

| Capability | Default roles | Purpose |
| --- | --- | --- |
| `qtype/mediatag:managepresets` | Manager | Manage the tag presets of the site or a course category |

The plugin has no web services.

## Security and privacy

- Responses are stored by the Moodle question engine and covered by its privacy provider.
- The plugin stores who last changed each tag preset, and the defaults a teacher last used for new questions (user
  preferences). Both are exported on request. Because presets are shared, deleting the data of a user keeps the preset
  and removes the link to the user.
- Captions of an audio question are not sent to students when the interactive transcript is turned off.

## Backup and restore

Backups contain the options, tags, events, media, captions, feedback and hints. Student attempts keep their markers and
play counts. Restoring into the same site reuses shared questions that have not changed.

## Accessibility

The player and the marker table work with the keyboard, and changes are announced to screen readers. Tags use a
colour-blind safe palette and carry a shape and a number in addition to the colour.

## Known limitations

- The browser enforces the playback limits. They cannot stop someone from downloading the file or recording the sound.
- With hybrid grading, the manual grading behaviour of Moodle hides all automatic feedback from students, as for essays.
  Students see the comment and mark of the teacher.
- The Moodle app shows these questions as not supported.

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Licensed under the [GNU General Public License v3 or later](LICENSE).
Provided without warranty; use at your own risk.
