# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Database: ______  Browser: ______

## Setup

- Moodle 4.5 to 5.3 with PHP 8.1 or later, PostgreSQL or MariaDB, on a site that is only for testing
- The plugin in `question/type/mediatag` (from Moodle 5.1 on `public/question/type/mediatag`) and installed under *Site
  administration > Notifications*
- *Site administration > Development > Debugging* on DEVELOPER, and `composer install` in the folder of Moodle. The
  script below needs both.
- Chrome or Firefox, and a phone or the phone view of the browser with 390 pixels width

From the folder of Moodle (below `public` from Moodle 5.1 on):

```bash
php question/type/mediatag/tests/real/seed.php --students=300 --password=choose-one
```

The script takes about half a minute. It prints the addresses of the quizzes and the names of the people. Delete the
course afterwards to remove everything except the people.

## Test data

| Data | Content |
|---|---|
| Course | "Trial A & B: p<0.05 (mediatag)", six separate groups, among them `Lab "B" & <i>co</i>` |
| Students | 300, names such as `<b>Ann</b>`, D'Arcy, 李 and Мария; every fiftieth is in no group |
| `...teacher` | teacher, sees all groups |
| `...tutor` | non-editing teacher, only in `Lab "B" & <i>co</i>` |
| `...nogroup` | non-editing teacher without a group |
| Quiz "Media tags: all kinds" | 9 questions, deferred feedback, one finished attempt per student |
| Quiz "Media tags: several tries" | the same questions, "Interactive with multiple tries" |
| Answers | for each question about 40 % right, 30 % partly right, 20 % wrong, 10 % empty |

| Question | Setting |
|---|---|
| 1 to 4 | ranges: overlap with three plays, overlap with full credit, two of two, precise times without a grace buffer |
| 5, 6 | points: proximity; one of one |
| 7, 8 | no tags: two of three; overlap |
| 9 | critique with observations, graded by the teacher |

## Automatic tests

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite qtype_mediatag_testsuite` | no failures, no deprecations |
| One test | `vendor/bin/phpunit --filter test_right_answer_of_precise_events` | no failures |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@qtype_mediatag` | all scenarios pass |
| JavaScript tests, in the folder of the plugin, Node.js 22.15 or later | `node --test 'tests/js/*.test.mjs'` | `fail 0` |
| Style | `moodle-plugin-ci phpcs --max-warnings 0 question/type/mediatag` | no output |
| JavaScript and styles | `npx grunt amd stylelint` in the plugin | no changes in `amd/build` |

Cases marked (automatic) are also covered by a unit or browser test. Try them by hand after changes to the page.

## Short round

- [ ] TP-01 Preview question 2 as `...teacher`. *Set start*, *Forward 1 second* twice, *Set end*, "Hesitation". A marker
  with these times is in the table. (automatic)
- [ ] TP-02 Change the start and the end of the marker in the table. The marker on the timeline moves. (automatic)
- [ ] TP-03 Drag a handle of the marker on the timeline. The number in the table follows.
- [ ] TP-04 With the timeline in focus: I, L, L, O, 2. A marker of two seconds with the second tag.
- [ ] TP-05 Submit. The review shows two tracks: the markers of the student and the expected events. (automatic)
- [ ] TP-06 Question 5 "Points": *Drop a pin here* near an event earns full or partial credit. (automatic)
- [ ] TP-07 Create a question with a recording, mark one event, save, and open the preview. (automatic)
- [ ] TP-08 Export the category as Moodle XML and import it into another quiz. The recording plays there.
- [ ] TP-09 Open an attempt with 390 pixels width. All buttons can be tapped, the table of markers scrolls in its own
  frame.
- [ ] TP-10 Open an attempt with 768 pixels width. The question is as wide as the others, the page does not scroll
  sideways.
- [ ] TP-68 On Moodle 4.5, open an attempt, a review, the form and the page for tag presets with 390 and with 1366
  pixels width. They look the same as on Moodle 5.3, apart from the colours and spaces of the site itself.
- [ ] TP-11 Look at the browser console on the attempt, the review and the form. No errors of the plugin.

## Answering, as a student

- [ ] TP-20 Question 2: both events with the right tags. 1.00 of 1.00. (automatic)
- [ ] TP-21 Question 2: one event twice as long as expected. Partial credit by overlap.
- [ ] TP-22 Question 1: play for eight seconds, pause, go back to the start, three times. Then "Plays left: 0 of 3" is
  shown. Reload the page and press play: a note says that all plays are used, and markers can still be changed.
- [ ] TP-23 Question 1: *Forward 1 second* does nothing before the recording was played. Going back works.
- [ ] TP-24 Question 3 "two of two": two right markers and one stray one. The stray marker costs marks.
- [ ] TP-25 Question 4: events at 14.123 to 19.877 and 30.005 to 32.4999 seconds without a grace buffer. *Fill in
  correct responses* in the preview and submit. Full marks. (automatic) With markers set by hand, which snap to tenths
  of a second, the mark is just below.
- [ ] TP-26 Question 6 "one of one": a pin outside the zero-credit window earns nothing.
- [ ] TP-27 Question 7 "No tags": no tag buttons, two of three events are enough. (automatic)
- [ ] TP-28 Question 9 "Critique": write `Rate <90 per minute, "slow" & steady: p<0.05` as observation. The whole text
  appears in the review, the reports and the manual grading. (automatic)
- [ ] TP-29 Type "abc", "-5" and "99:99" as time. The field returns to the last valid time. "3.5" becomes 00:03.5.
- [ ] TP-32 Question 2: *Set start*, then *Set end* without moving, and once more after *Back 1 second*. No marker appears,
  the line below the player says that the end must come after the start. *Forward 1 second* twice and *Set end* then
  finish the marker. (automatic)
- [ ] TP-30 Leave the page and return, then reload. All markers and observations are there.
- [ ] TP-31 Quiz "several tries": one right and one wrong marker, *Check*, *Try again*. The markers can be changed.
  (automatic)
- [ ] TP-33 A quiz page with questions 5 and 2: place a pin in the one, a range in the other, next page, back, delete the pin,
  next page, back. Each question has only its own markers, and the deleted pin stays away. (automatic)
- [ ] TP-34 Question 1 after all plays are used: open the attempt in another browser. There are no plays left there either.
  (automatic)
- [ ] TP-35 Block the address of the recording in the browser tools and reload. A message names the problem, markers made
  before are still in the table. (automatic)
- [ ] TP-36 Type "14,5" as a start and "30" as a start behind the end. The first is 00:14.5, the second is refused with a
  message. (automatic)
- [ ] TP-69 Question with observations at 1366 pixels: all columns of the marker table are visible without scrolling, up to the buttons for playing and deleting.

## Review, review options and grading

- [ ] TP-40 During an attempt, the page source contains neither the expected events nor their feedback. (automatic)
- [ ] TP-41 Switch off "Right answer" in the quiz. The track of the expected events is gone, also from the page source.
  (automatic)
- [ ] TP-42 Switch off "Whether correct". Markers appear without a verdict. (automatic)
- [ ] TP-43 Switch off "Show the interactive transcript" in a question with captions. The page has no link to the
  caption file. (automatic)
- [ ] TP-44 *Manual grading*, question 9: the suggested mark for placement and tags is shown. Enter 0.7 and a comment.
  The attempt has both.
- [ ] TP-46 Play without marking, next page, back, mark, next page, back, delete the marker, submit. The response history
  lists every step without a placeholder such as `{$a}`. (automatic)
- [ ] TP-45 As `...tutor`, *Manual grading* offers only answers of the own group. As `...nogroup`, nothing.

## Authoring, as a teacher

- [ ] TP-50 Save without a recording and without an event. The form names both. (automatic)
- [ ] TP-51 Write "Too fast when n<30 & p<0.05" as feedback for an event, save, answer. The whole text appears.
  (automatic)
- [ ] TP-52 Edit and save each of the 9 questions without a change. The XML export is the same as before.
- [ ] TP-53 As administrator, add a tag preset for the site, use it in a question, change and delete it. The question
  keeps its tags. (automatic)
- [ ] TP-56 Edit a preset with own colours and icons, change only its name, save and open it again. Colours and icons are
  the same. (automatic)
- [ ] TP-58 Use "Significant (p<0.05) & n>30" as a tag and "Trends with p<0.05" as the name of a preset. Both are complete in
  the form, the attempt, the review and the list of presets. (automatic)
- [ ] TP-59 As manager of one category only, open a preset of this category, log out in a second tab, press *Save changes* and
  log in. The same preset is open, unchanged. The presets of the site are refused. (automatic)
- [ ] TP-70 Event from 00:14.123 to 00:19.877: drag its start on the timeline. The end keeps 00:19.877. A click on a handle
  changes nothing. (automatic)
- [ ] TP-71 Weight or grace buffer `123456`, media length `1e12`. The form names the largest number. (automatic)
- [ ] TP-72 Penalty for wrong markers 7 %: save and open again. The field shows 7. (automatic)
- [ ] TP-73 Edit an exported XML file: `1e999` as media length, grace buffer and weight. The import gives a question and no
  database error. (automatic)
- [ ] TP-57 In the editing form of a question, *Set start* and *Set end* at the same place. No row is filled in.
- [ ] TP-54 Open the page of the presets as teacher of a course, as student and without a login. Only people with the
  permission to manage presets get it.
- [ ] TP-55 Open a question as `...tutor`. The editing form is refused.

## Reports, regrading and copies, as a teacher

- [ ] TP-60 Grades, Responses and Statistics of "Media tags: all kinds": 300 attempts, observations with `<` and `&`
  appear as typed.
- [ ] TP-61 Rename a tag and regrade all attempts. It works, markers carry the new name. (automatic)
- [ ] TP-62 Add a third tag at the end and regrade. It works, no mark changes. (automatic)
- [ ] TP-63 Let two tags change places and regrade. It is refused with an explanation, all marks stay. (automatic)
- [ ] TP-64 Change the mode from ranges to points and regrade. It is refused. (automatic)
- [ ] TP-65 Duplicate the quiz. The copy has 9 questions and no attempts, the recordings play.
- [ ] TP-66 Back up the course with users and restore it. Recordings, attempts, marks and observations are the same.
  (automatic)
- [ ] TP-67 Reset the course with "Remove all quiz attempts". No attempts are left, the questions work.

## Real test

300 students, 9 questions, 298 or more finished attempts per quiz.

1. Run the script. Open every report of both quizzes as teacher, tutor and the teacher without a group.
2. Answer both quizzes yourself, once with the mouse, once with the keyboard only, once on a phone.
3. Answer a quiz that also contains other question types on the same page. The keys I, O and 1 to 9 act only on the
   focused question.
4. Regrade everything without a change. No mark may differ.
5. Install the previous release, make attempts, then update. Marks and texts of finished attempts are the same as
   before, except for observations that were cut.
6. Edit and save every question without a change and compare the XML export before and after.

| Measured with version 1.0.2 | Result | Limit |
|---|---|---|
| Review of 9 questions | 0.3 s, 104 database reads | 1.5 s |
| Editing form | 0.4 s, 244 database reads | 2 s |
| Responses report, 30 rows of 298 | 0.4 s | 3 s |
| Statistics, calculated anew from 298 attempts | 0.3 s | 10 s |
| 298 attempts with 9 answers each, submitted and graded | 14 s | 60 s |
| Backup and two restores with 298 attempts | under 50 s | 3 minutes |

Moodle 5.3, PHP 8.4, PostgreSQL, December 2026, one computer for server, database and browser.

## Tracing a problem

- Answers are in the table `question_attempt_step_data`, name `markers`: start and end in seconds, number of the tag,
  observation. Expected events are in `qtype_mediatag_spans`, tags in `qtype_mediatag_tags`.
- The console message "not a valid selector" on attempts comes from `theme/boost/aria.js` of Moodle and has no effect.
- The player does not start: open the address of the recording directly. The browser has to support its format.
- A mark looks wrong: calculate it with the formula under *Grading* in the README. Look at the grace buffer first.
- Students can play too often: the browser enforces the limit, see *Known limitations*.
- A report needs the version of the plugin, Moodle and the browser, the question as Moodle XML, the answer as text
  (*Response history* in the review), and the messages of the browser console.
