# Upgrading

Notes for developers and site administrators moving between versions of Media annotation.

## 0.1.0

First release. No upgrade steps.

- Responses store two variables: `markers` (JSON list of `{start, end, tag, note}`, times in seconds, `tag` is the tag
  number) and `plays` (plays used).
- Graders implement `\qtype_mediatag\grading\grader` and are created by `\qtype_mediatag\grading\grader_factory`.
