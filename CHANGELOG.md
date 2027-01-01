# Changelog

All notable changes to this plugin are documented here.

## 1.0.5

- Every template and stylesheet names its copyright holder and licence, as Moodle asks for. Nothing changes in use.

## 1.0.4

- Labels of tags and names of presets keep signs such as "p<0.05". Before, the rest of the text was cut off when they were
  saved. Texts that were cut have to be entered again.
- After a long break, *Save changes* on a tag preset leads back to this preset after the login. Before, people ended at an
  error message, or at the presets of the site.
- Editing form: dragging one end of an event no longer rounds the exact time of the other end, and a click on a handle
  changes nothing.
- Editing form: percentages are shown as they were typed, 7 instead of 7.000000000000001.
- Editing form and import: numbers too large for the database are named or limited instead of ending in a database error.
- Tags and feedback with control characters no longer prevent the import of an exported question.
- Very long answers, for example 100 markers with long observations in Chinese or Cyrillic, were not read and counted as empty.
- The response history names steps without markers. Before, it showed "Saved: {$a}".

## 1.0.3

- Fixed: the column *Observation* was cut off in a quiz at the usual width. The whole table fits now.

## 1.0.2

- Fixed: observations of students were cut at a "<", as in "Rate <90 per minute", in the review and the
  reports. The full text was stored and is shown now, also for earlier attempts.
- Fixed: feedback for events was cut at a "<" when the question was saved, restored or imported.
- Fixed: "Fill in correct responses" in the preview was marked as partly right for events with times such as 14.123
  seconds and no grace buffer, because answers were rounded to hundredths of a second. Students still mark in tenths of
  a second, so give events a grace buffer. Marks of earlier answers do not change.
- Fixed: attempts are no longer regraded with a version that has another mode or whose tags changed places, because
  markers would have taken on the tag that is now in that place. Renaming tags and adding one at the end is possible.
- Fixed: editing a tag preset showed the standard colours and icons instead of the saved ones, and saving replaced them,
  even when only the name was changed. Questions that already use the preset keep their own copy. A preset that was
  edited before does not show what it had: please check its colours and icons.
- Fixed: "Set end" at or before the start created a marker without a length or one that ran backwards, for students and
  in the editing form. The message "The end must come after the start" appears now and the start stays set. Stored
  answers are not touched and keep their marks.
- Fixed: opening and saving a question rounded the times of its events to tenths of a second, so an imported event at
  14.123 seconds moved to 14.1. The form shows all digits now.
- Fixed: on tablets and narrow windows, the table of markers made the question wider than the others, and on tablets
  wider than the page. The table scrolls in its own frame now.
- Fixed: on Moodle 4.5, the introduction on the page for tag presets was black instead of grey.

## 1.0.1

- Security: the captions of an audio question no longer reach students when "Show the interactive transcript" is off.
  Until now the page held a link to the file, and so to the full transcript of the recording.
- Security: tag labels from Moodle XML files and backups are cleaned like those typed into the form, and are escaped in
  the list of expected tags.
- The help texts of the playback limits say that the browser enforces them.

## 1.0.0

- First stable release.
- Tests for the graders, the response parser, the question and question type classes and attempts with the deferred,
  interactive, immediate and manual behaviours. Test questions for all four modes are available to the question
  generator (`range`, `point`, `notags` and `critique`).
- Behat scenarios for creating a question with a recording, answering with the player, review, tag presets and course
  backup.
- README: screenshots of the player, the review and the editor, and a summary of the grading methods.

## 0.4.0

- Student player: play and pause, 1 and 0.1 second steps, speed menu, a timeline with the waveform and draggable
  markers, set start and end (or drop a pin), tag choices, a table to type exact times, tags and observations, and a
  loop preview of the selected marker. Everything works from the keyboard, with shortcuts while the focus is in the
  player and announcements for screen readers.
- Playback limits: play limit (going back more than 5 seconds starts a new play), locked speed and no skipping ahead
  during the first play. Plays carry over between quiz pages.
- Interactive transcript from the WebVTT captions; captions on video can be turned off.
- Review: the student's markers and the answer key on two tracks with tables. Outcomes, event feedback and the key
  follow the quiz review options. Selecting a marker or event plays that part of the recording.
- Play-and-mark editor in the question form: mark events with I and O while listening, drag their edges, choose the
  expected tag with the number keys. It fills in the media length and stores the waveform, so students never decode
  the recording.
- Teachers grading a hybrid question see the suggested mark for placement and tags.
- Fixed: editing a question showed the default grace, weight, tag colour and shape instead of the saved ones, so saving
  it again reset them.

## 0.3.0

- Course and activity backup, restore and duplication with options, tags, targets, distractors, media, captions,
  combined feedback and hints. Student attempts keep their markers and play counts.
- Restoring into the same site reuses shared questions that have not changed instead of copying them.
- Links to course pages in feedback, tag labels and event notes point to the restored course.

## 0.2.0

- Tag presets for the site and for course categories: management pages, a preset menu and "Save these tags as a
  preset" in the question editor. Presets of a deleted category are removed.
- Events for created, updated and deleted presets.
- Privacy provider for preset authorship and the defaults saved for new questions.
- Upgrade repairs tables left by development builds: tables that lack fields are rebuilt and their rows copied; the
  old copy is kept as `qtype_mediatag_old_<table>` until uninstall. Uninstalling also removes saved defaults.
- Fixed: the defaults for minimum overlap, wrong-tag credit and false-positive penalty were not remembered for new
  questions.
- Fixed: new tag rows did not get their default colour and shape.

## 0.1.0

- New question type with four interaction modes (range and tag, point events, ranges without tags, annotate, tag and
  critique) and four grading methods (temporal overlap with grace buffers, point proximity, K of N mastery, hybrid
  automatic and teacher grading).
- Editing form with media and WebVTT captions upload, playback limits, tags with a colour-blind safe palette, targets
  and distractors with grace buffers, weights and feedback, combined feedback and hints.
- Moodle XML import and export, including the media and captions files.
- Site defaults for new questions.
