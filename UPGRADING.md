# Upgrading

Notes for developers and site administrators moving between versions of Media annotation.

## 1.0.0

- No database changes.
- `tests/helper.php` defines the test questions `range`, `point`, `notags` and `critique` for
  `test_question_maker` and the `core_question` generator (Behat `template` column). Saved test questions get the
  recording `tests/fixtures/tones.wav`.

## 0.4.0

- No database changes.
- Questions edited with 0.1.0 to 0.3.0 may have lost their grace buffers, target weights and tag colours or shapes:
  the form showed the defaults and saving stored them. Check questions that were edited, not only created or imported.
- New renderer, templates `qtype_mediatag/player`, `media_stage`, `review_tracks`, `author_editor`, `tag_badge` and
  `hybrid_suggestion`, and AMD modules `student_mediatag`, `review`, `author_mediatag`, `player`, `timeline`,
  `transcript`, `waveform_core`, `timeutil` and `dom`.
- The browser modules get their settings from the `data-qmtag-config` attribute, built by
  `\qtype_mediatag\output\js_config`. It must never contain targets or distractors.

## 0.3.0

- No database changes. Backups made with earlier versions hold no media annotation data; make new ones.
- Tag presets belong to the site or a category and are not part of course backups.

## 0.2.0

- Upgrade step `2026122100` compares the installed tables with `db/install.xml`. Missing tables are created. A table
  that lacks fields is renamed to `qtype_mediatag_old_<table>`, created again and its rows copied (ids kept); the
  upgrade lists every repaired table. Check the old copies, then uninstall them by uninstalling the plugin or drop them
  by hand.
- New cache definition `qtype_mediatag/presets` (application cache, keyed by context id).
- New events `\qtype_mediatag\event\preset_created`, `preset_updated` and `preset_deleted`; automatic changes are logged
  with user id 0 and `other['automatic'] = true`.
- `\qtype_mediatag\local\preset_manager` is the only write path for presets.

## 0.1.0

First release. No upgrade steps.

- Responses store two variables: `markers` (JSON list of `{start, end, tag, note}`, times in seconds, `tag` is the tag
  number) and `plays` (plays used).
- Graders implement `\qtype_mediatag\grading\grader` and are created by `\qtype_mediatag\grading\grader_factory`.
