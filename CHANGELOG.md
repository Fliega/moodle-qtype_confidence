# Changelog

All notable changes to this plugin are documented here.

## 1.0.4

- Every template and stylesheet names its copyright holder and licence, as Moodle asks for. Nothing changes in use.

## 1.0.3

- Numerical questions: a number with the wrong decimal sign, such as "9,81" on an English site, was read as 981 and marked
  wrong. Students now get a message and can correct it. Tolerances in the editing form are checked in the same way.
- The response history shows a confidence that was chosen without an answer, and an emptied answer.
- Labels of two inputs keep signs such as "p<0.05".
- The badge in the review shows marks only when they are the marks of the question, for example not after several tries.
- A click on the slider counts as a choice, also where it already stands.

## 1.0.2

- Fixed: with the dark colours of Moodle 5.3, the number in the chosen confidence level was dark grey on blue and hard to
  read. It is white now.
- Fixed: on Moodle 4.5, the calibration page showed badges without colour and figures that ran together, as in
  "AnswersCorrectConfidence", and the review badge and the slider were not laid out. Both look the same as on Moodle 5.3
  now.

## 1.0.1

- Security: the confidence calibration page respects separate groups. Teachers without access to all groups see the
  numbers of their own group only, and nothing when they are in no group. A group menu is shown when the quiz uses groups.
- Security: the coaching tip in the feedback is shown only when the review settings show whether the answer is correct,
  because the tip gives that away.
- Security: the net multiplier in the review badge is hidden together with the marks.

## 1.0.0

- First stable release.
- Labels of the answer inputs and the confidence choice no longer show the question number on screen; it is kept for
  screen readers, as in the core question types.
- Acceptance tests for creating a question, the payoff preview, previewing with levels, number keys and the percentage
  slider, the review with coaching tip, and the calibration page, including accessibility checks.
- Screenshots in the README.

## 0.4.0

- Confidence levels shown as large choice buttons with number hotkeys; the percentage input gets a slider.
- Risk pill under the confidence choice that tells students what they gain if right and lose if wrong, read out by
  screen readers as it changes.
- Review badge with the calibration group, the confidence used and the net multiplier of the mark.
- Payoff preview in the editing form that updates as the settings change, with a button that copies a preset into the
  custom multipliers.
- Stylesheet that follows the theme colours, including dark mode.

## 0.3.0

- Confidence calibration page for teachers: share of answers per calibration group, correctness against confidence, a
  verdict per question and a recommended next step for each quiz. Linked from the course navigation and cached.
- Coaching tip in the review feedback that names the calibration group of the answer. Can be turned off in the settings.
- Event when a teacher views the calibration of a quiz.

## 0.2.0

- Backup and restore of confidence questions, including answer feedback files and student attempts. Unchanged questions
  are reused on restore.
- Upgrade step that repairs tables left by development builds, keeping their rows. The old table is kept until the
  plugin is uninstalled.
- Uninstalling removes the saved defaults of teachers.

## 0.1.0

- New question type that combines a short answer with a confidence choice. Four answer modes: text with wildcards,
  numbers with tolerance and units, regular expressions, and two answers that share one confidence choice.
- Three confidence inputs: three levels, five levels or a percentage.
- Scoring with a payoff matrix (classic, gentle, safety critical or custom multipliers) or with a quadratic rule, with or
  without negative marks.
- Editing form with checks for answers, patterns, units, multipliers and the model answer.
- Response analysis of the quiz statistics report shows how well confidence matches correctness.
- Moodle XML import and export, including the files in answer feedback.
- Site defaults for new questions and a privacy provider.
