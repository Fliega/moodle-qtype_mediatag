# Listing for the Moodle plugins directory

## Name

Media annotation: audio and video question type

## Short summary

Audio and video question type for Moodle 4.5 to 5.3 quizzes: students mark moments or time ranges in a recording and tag them. Timing and tags are marked automatically, written comments by the teacher.

## Description

"At what point does the speaker make the grammar mistake?" In most quizzes the answer becomes a typed time code, which is hard to compare, or a multiple choice list that gives the options away.

Here the student works on the recording itself. They play it, set a start and an end or drop a pin, and choose a tag such as wrong tense, dominant chord or open question.

### Where it fits

- Languages: find pronunciation or grammar errors in a recorded talk
- Music: mark chord changes or the entry of a theme
- Health professions: spot communication techniques in a recorded consultation
- Teacher education: tag events in a classroom video
- Sport and traffic: show when a foul or a hazard becomes visible

### Four kinds of task

1. Range and tag: mark when an event starts and ends, and say what it is.
2. Ranges without tags: mark the passage only.
3. Point events: pin the exact moment.
4. Annotate, tag and critique: mark, tag and write an observation for each marker.

### Automatic marks and teacher marks

The first three tasks are marked by Moodle. Your answer key holds the events with their times, and tolerances allow for reaction time. For ranges, the overlap counts. For points, the distance counts: with the standard settings, a pin within one second of the event earns full credit and one that is three seconds away earns none. The right place with the wrong tag can earn part of the credit, and surplus markers can cost marks. You can also ask for a number of events, for example any five out of eight.

With hybrid grading, available only for the critique task, Moodle suggests a mark for timing and tags. The teacher reads the observations and enters the final mark. Until then the question waits for manual grading, and students see the teacher's comment and mark without the automatic feedback.

### Preparing a recording

Upload an audio or video file, and captions in WebVTT format if you have them. Play the file in the editing form and press I and O to mark the start and end of each event. Captions can also be shown to students as a clickable transcript. For listening tests, limit the number of plays, fix the speed or prevent skipping ahead during the first play.

Tag sets that several teachers use can be saved as presets for the site or a course category. By default only managers can do this (`qtype/mediatag:managepresets`). All teachers who may write questions can apply them.

### Steps for the administrator

1. Install the plugin. It has no dependencies.
2. Check the default tolerances and penalties under Site administration > Plugins > Question types > Media annotation.
3. Add shared tags on the page Media annotation tag presets (site), in the same section.
4. Check that your upload limit is large enough for the recordings.

Teachers then find Media annotation in the list of question types of any question bank.

### Accessibility

Player and markers can be used from the keyboard, and exact times can be typed in a table. Tags have a shape and a number besides their colour. Provide captions or an alternative task for students who cannot hear or see the recording.

### Privacy

Recordings, captions and answers stay in your Moodle site, and no streaming or analysis service is involved. Answers belong to the quiz attempt and follow Moodle's own export and deletion. The plugin itself records who last changed a tag preset and the form defaults of each author, and reports both through the Privacy API. If real people can be heard or seen in a recording, you need their consent as with any other course material.

### Things to know

- Play limits work in the browser. They do not stop a determined student from saving the file.
- MP3, MP4 (H.264) and WebM play in all current browsers. Other formats depend on the browser.
- Links to video platforms cannot be used. The file has to be uploaded.
- Files above 50 MB are shown without a waveform unless you raise the limit.
- The Moodle App shows the question as not supported.

## Tags

video question, audio question, question type, video annotation, listening test, timestamps, language learning, OSCE

## Links

- Source code: https://github.com/Fliega/moodle-qtype_mediatag
- Documentation: https://github.com/Fliega/moodle-qtype_mediatag#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_mediatag/issues
