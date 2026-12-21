# Upgrading

Notes for developers and site administrators moving between versions of Confidence.

## 0.1.0

First release. No upgrade steps.

- Responses store `answer`, for two inputs also `answer2`, and `confidence` (level number, or a percentage from 0 to 100).
- Scoring strategies implement `\qtype_confidence\grading\grader_interface`. `\qtype_confidence\grading\scorer` applies the
  scaling and the floor to all of them.
