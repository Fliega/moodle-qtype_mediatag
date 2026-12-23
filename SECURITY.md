# Security policy

## Supported versions

Security fixes are made for the latest release. Media annotation supports Moodle 4.5 LTS and later; see the README for the tested
versions.

## Reporting a vulnerability

Do not report security problems in public issues, discussions or pull requests. Use
[private vulnerability reporting](https://github.com/Fliega/moodle-qtype_mediatag/security/advisories/new) instead (**Security** tab, **Report a vulnerability**).

Include the plugin version, the Moodle version, the steps to reproduce the problem and the impact you see. Leave out
personal data, passwords and tokens.

## Scope

Answer leaks matter most for this plugin: if a student can see the target events, their timing or the grade of a
marker before the quiz review settings allow it, or the captions of an audio question whose transcript is switched off,
please report it here. The playback limits (plays, speed, skipping ahead) work in the browser only: getting around them by
opening the media file directly is a known limitation, not a vulnerability.

## Process

1. Reports are acknowledged within 5 working days.
2. The problem is confirmed and fixed, and a new version is released.
3. The advisory is published after the fixed release is available (coordinated disclosure). Reporters are credited unless
   they prefer to stay anonymous.
