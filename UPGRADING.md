# Upgrading

Notes for developers and site administrators moving between versions of Confidence.

## 1.0.0

- No database or API changes.
- The `legend` of the template `qtype_confidence/confidence_selector` is now HTML (the question number sits in a
  screen-reader-only span) and is printed unescaped. Themes that override the template should do the same.

## 0.3.0

- No database changes. New cache definition `qtype_confidence/calibration` (application cache, key = quiz id), new hook
  callback for `\core\hook\navigation\secondary_extend` and new setting `qtype_confidence/showcoaching` (default on).
- `\qtype_confidence\local\calibration_report::for_quiz()` returns the calibration totals of a quiz for other reports.

## 0.2.0

- The upgrade compares the tables with `db/install.xml`. A table that lacks fields is renamed to
  `qtype_confidence_old_<name>`, created again and filled with the old rows. Check the notices of the upgrade; the old
  tables are dropped when the plugin is uninstalled.
- Backups use the elements `confidence` (options) and `qconf_answers/qconf_answer` below
  `plugin_qtype_confidence_question`. Fields follow the column order of `install.xml`.
- `qtype_confidence::build_options()` and `qtype_confidence::clean_answer()` are public, so restores clean values like
  the editing form.

## 0.1.0

First release. No upgrade steps.

- Responses store `answer`, for two inputs also `answer2`, and `confidence` (level number, or a percentage from 0 to 100).
- Scoring strategies implement `\qtype_confidence\grading\grader_interface`. `\qtype_confidence\grading\scorer` applies the
  scaling and the floor to all of them.
