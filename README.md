# Media annotation (qtype_mediatag)

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)
[![Moodle Plugin CI](https://github.com/Fliega/moodle-qtype_mediatag/actions/workflows/ci.yml/badge.svg)](https://github.com/Fliega/moodle-qtype_mediatag/actions/workflows/ci.yml)

A Moodle question type for timing and spotting tasks in audio and video. Students play a recording, mark the moments or
time ranges where events happen, tag each one and, if asked, write an observation. Markers are graded on the server
against the teacher's target events.

![Student player with two tagged markers](docs/screenshots/player.svg)

## What it does

- **Four interaction modes:** range and tag, point events, ranges without tags, and annotate, tag and critique.
- **Four grading methods:** temporal overlap (t-IoU) with reaction-time grace buffers, point proximity with linear
  decay, K of N mastery, and hybrid automatic plus teacher grading for written observations.
- **Fair scoring:** per-event grace buffers and weights, partial credit for the right moment with the wrong tag, a
  penalty for stray markers, and distractor events with their own feedback.
- **Exam controls:** play limit, locked playback speed and no skipping ahead during the first play.
- **Accessible tags:** a colour-blind safe palette with a shape and a number for every tag.
- **Portable:** media and WebVTT captions are stored with the question and travel with course backups and
  Moodle XML export and import.

## Answering a question

Students play the recording with the player's own controls and mark events on the timeline below it: *Set start* and
*Set end* for ranges, *Drop a pin here* for points. Markers can be dragged on the timeline or typed exactly in the
table (MM:SS.d or seconds). The keyboard works throughout; the shortcuts apply while the focus is in the player:

| Key | Action |
| --- | --- |
| K | Play or pause |
| J / L | Back or forward 1 second |
| , / . | Back or forward 0.1 seconds |
| I / O | Set the start and the end (I drops a pin in point mode) |
| R | Play the selected marker |
| 1 to 9 | Choose a tag for the selected marker |
| Delete | Delete the selected marker |

On review, the student's markers and the answer key appear on two tracks. Selecting a marker or event plays that part
of the recording.

![Review with the student track and the answer key](docs/screenshots/review.svg)

## Writing a question

Upload the recording and, optionally, WebVTT captions. The play-and-mark editor appears above the event rows: play the
recording, press I and O to mark each event, drag the edges to fine-tune, and press 1 to 9 for the expected tag. The
editor fills in the media length and draws the waveform once, so students do not decode the recording.

![Play-and-mark editor](docs/screenshots/editor.svg)

## Grading

| Method | Modes | Score per event |
| --- | --- | --- |
| Temporal overlap (t-IoU) | Ranges | Overlap divided by union, after boundaries within the event's grace buffer snap to it. Below the minimum overlap the marker does not count. |
| Point proximity | Points | Full credit inside the strict window, falling linearly to nothing at the maximum window. |
| K of N | All | Full marks once K events are identified with the right tag, otherwise identified / K. |
| Hybrid | Critique | t-IoU for placement and tags, scaled by the automatic share; the teacher adds the mark for the observations. |

Markers and events are paired one to one, best fit first. The question mark is
`(sum of weight x score x tag factor - stray markers x penalty x average weight) / sum of weights`, kept between 0
and 1. The tag factor is 1 for the right tag and the wrong-tag credit otherwise.

## Use cases

Language learning (pronunciation or grammar errors), music theory (chord changes), clinical interviews and OSCE
reviews, classroom observation in teacher education, sports officiating, hazard perception and film analysis.

## Requirements

- Moodle 4.5 LTS to 5.3
- PHP 8.1 or later (as required by your Moodle version)
- A browser that plays the uploaded format (MP3, MP4/H.264 and WebM play in all current browsers)

## Installation

1. Copy the plugin to `question/type/mediatag` in your Moodle code (Moodle 5.1 and later: `public/question/type/mediatag`),
   or install the release zip under *Site administration > Plugins > Install plugins*.
2. Visit *Site administration > Notifications* to finish the installation.
3. Optionally adjust the defaults for new questions under *Site administration > Plugins > Question types > Media
   annotation*.

To uninstall, delete all media annotation questions, then uninstall the plugin under *Site administration > Plugins >
Plugins overview*. The question type can be disabled under *Site administration > Plugins > Question types > Manage
question types* without uninstalling it.

## Tag presets

Tag presets are reusable tag sets, for example *Phonetic errors* or *Clinical communication*. Site presets are managed
under *Site administration > Plugins > Question types > Media annotation tag presets (site)*; category presets from
the category's *More* menu (*Media annotation tag presets*). In the question editor, teachers pick a preset to copy its
tags into the question, or save the question's tags as a new preset. Presets are copies: changing or deleting one never
changes existing questions. Presets of a deleted category are removed with it.

## Capabilities

| Capability | Default | Purpose |
| --- | --- | --- |
| `qtype/mediatag:managepresets` | Manager | Manage the tag presets of the site or a course category |

## Privacy

Responses are stored by the Moodle question engine and covered by its privacy provider. This plugin stores who last
changed each tag preset and the defaults a teacher last used for new questions (user preferences). Both are exported on
request. Because presets are shared, deleting a user's data keeps the preset and removes the link to the user.

## Limitations

- Playback limits guide honest students. They cannot stop someone from downloading the file or recording the sound.
- With hybrid grading, Moodle's manual grading behaviour hides all automatic feedback from students, as for essays;
  students see the teacher's comment and mark.
- The Moodle app shows these questions as not supported.

## Testing

PHPUnit covers the graders, the response parser, the question and question type classes, attempts with the deferred,
interactive, immediate and manual behaviours, backup and restore, presets, privacy and the renderer. Behat covers
creating a question with a recording, answering with the player, review, presets and course backup. Both run in
GitHub Actions on every supported Moodle version with `moodle-plugin-ci`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security problems: see [SECURITY.md](SECURITY.md).

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Released under the
[GNU General Public License v3 or later](LICENSE).

Use at your own risk.
