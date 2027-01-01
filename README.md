<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Media annotation, a Moodle question type. A waveform with four time windows of the teacher and four tags of the student. One is right, one half a second late, one has the wrong tag, one marks nothing, and one event was missed: 1.85 of 4 points."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-qtype_mediatag/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/reference.md#grading"><img src="docs/images/button-marking.svg" width="178" alt="All ways of marking"></a>
</p>

A learner reads a text aloud, and your students have to hear what goes wrong. They play the recording, mark each moment and say
what it was. You marked the same recording before, and Moodle compares the two. In the example above, in seconds:

| Event | Teacher | Student | Credit |
|---|---|---|---|
| Vowel | 3 to 5 | 3.2 to 5.1, *Vowel* | **1.0** Both ends are within the 0.3 s allowed for reaction time. |
| Stress | 8 to 10 | 8.5 to 10.5, *Stress* | **0.6** They share 1.5 of 2.5 seconds. |
| Vowel | 14 to 16 | 14.1 to 16, *Stress* | **0.5** Right place, wrong tag. |
| Linking | 20 to 22 | | **0** Missed. |
| | | 17.4 to 18.4 | **- 0.25** Nothing happened there. |

That is 1.85 of 4, or 46%. You can change every one of these numbers, or simply ask for K of N events.

It works with audio and video, for example a chord change, a patient interview, a lesson, a foul, or a hazard in traffic.
Students mark ranges or single points, and can add a written observation that you mark by hand.

<details>
<summary><b>Making the key</b>: press I and O while you listen</summary>

<br>

I and O set the start and the end of an event, the keys 1 to 9 choose the tag, and the edges can be dragged. Sets of tags such
as *Phonetic errors* can be kept for the site or a course category. Add WebVTT captions if you want an interactive transcript.

</details>

<details>
<summary><b>How often may they listen?</b> You decide, but only the browser enforces it.</summary>

<br>

You can limit the number of plays, lock the speed and forbid skipping ahead during the first play. None of this stops somebody
from downloading the file or recording the sound.

</details>

<details>
<summary><b>Good to know</b>: large files, observations marked by hand, no app</summary>

<br>

Files above 50 MB are shown without a waveform unless you raise the limit. If observations are marked by hand, students see
your comment and mark, but no automatic feedback, as with essays. The Moodle app shows these questions as not supported. MP3,
MP4 (H.264) and WebM play in all current browsers.

</details>

## Quality

<details>
<summary>124 unit tests, and a trial with 300 students and about 600 attempts. Not tried on Safari or with videos over a minute.</summary>

<br>

| What | How much (version 1.0.4; the rows marked * were measured with 1.0.2) |
|---|---|
| Unit tests | 124 tests with 723 checks, Moodle 4.5 and 5.3, each with PostgreSQL and MariaDB |
| Browser tests | 10 scenarios with 187 steps in Chrome on Moodle 4.5 and 5.3; in Firefox with version 1.0.3 |
| JavaScript tests | 31 tests in Node.js 22: marking, the editor of the teacher, slow and failed answers |
| Trial * | 300 students, 9 questions of all modes, two quizzes with about 300 attempts each, with regrading, backup and restore |
| Update * | from 1.0.1 with 298 attempts per quiz: no mark changed |
| Security * | presets, forms, reports and manual grading opened with different roles; broken, invented and very large answers |

Not tested: Safari, video files longer than a minute, screen readers in this version, and more than 300 students at the same
moment. The [test plan](docs/TEST_PLAN.md) shows how to try it on your own site.

</details>

**Install** on Moodle 4.5 to 5.3: upload the ZIP under *Site administration > Plugins > Install plugins*, or copy it to
`question/type/mediatag` (from Moodle 5.1 `public/question/type/mediatag`).

---

[Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | [Contribute](CONTRIBUTING.md) | [GPL v3 or later](LICENSE), by [Fliega](http://fliega.com), no warranty
