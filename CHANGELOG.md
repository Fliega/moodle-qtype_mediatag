# Changelog

All notable changes to this plugin are documented here.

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
