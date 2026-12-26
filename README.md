# Confidence question type for Moodle

A question type in which students give a short answer and state how sure they are. The mark depends on both.

[![CI](https://github.com/Fliega/moodle-qtype_confidence/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-qtype_confidence/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-qtype_confidence?include_prereleases&label=release)](https://github.com/Fliega/moodle-qtype_confidence/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Scoring](#scoring) · [Compatibility](#compatibility) · [Quality](#quality) · [Installation](#installation) ·
[Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![A question with two answers, the confidence levels and the possible gain and loss](docs/screenshots/student-confidence.png)

## Overview

The certainty-based marking behaviours of Moodle apply to a whole quiz. With `qtype_confidence`, the confidence choice
belongs to a single question. It can be combined with any other question type in the same quiz, and the author decides
how much confidence counts.

Each answer is assigned to a calibration group that compares confidence with correctness. Students see this group in the
review, and teachers see the results of a whole quiz on a calibration page.

## Features

### Answer modes

| Mode | Checks | Example |
| --- | --- | --- |
| Text | Words and phrases, with `*` as wildcard | Definitions, clinical terms |
| Number | Value within a tolerance, optionally with units | 9.81 m/s^2 |
| Pattern | A regular expression for the whole answer | Formulas, codes |
| Two answers | Two texts that share one confidence choice | Diagnosis and treatment |

Every accepted answer can have its own credit and feedback.

### Answering and review

- Confidence input with three levels, five levels or a percentage with a slider
- Display of the possible gain and loss under the choice, in marks when marks are shown and as a share of the mark
  otherwise
- Review badge with the calibration group, the confidence used and the net multiplier of the mark
- Optional coaching tip in the feedback

### Authoring and analysis

- Payoff preview in the editing form, with the marks for right and wrong answers at every confidence level
- *Edit these values* copies a preset into the custom multipliers as a starting point
- Calibration page for each quiz
- Moodle XML import and export

## Screenshots

| Percentage with slider | Review in the dark theme |
| --- | --- |
| ![Percentage input with slider and the possible gain and loss](docs/screenshots/student-slider.png) | ![Review badge and coaching tip in the dark theme](docs/screenshots/review-coaching-dark.png) |

**Payoff preview in the editing form**

![Payoff preview in the editing form](docs/screenshots/author-payoff-preview.png)

**Confidence calibration of a quiz**

![Confidence calibration page of a quiz](docs/screenshots/calibration-report.png)

## Compatibility

| | |
| --- | --- |
| Component | `qtype_confidence` |
| Install path | `question/type/confidence` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.2 (stable) |
| Dependencies | The short answer and numerical question types, which are part of Moodle |

## Quality

| What | How much, version 1.0.2 |
| --- | --- |
| Unit tests | 110 tests with 589 checks, on Moodle 4.5 (PostgreSQL) and 5.3 (PostgreSQL, MariaDB) |
| Browser tests | 9 scenarios with 150 steps in Chrome on Moodle 5.3, among them accessibility checks |
| Trial with realistic data | 300 students, 11 questions of all answer modes, two quizzes with about 300 attempts each: marks, reports, calibration page by role, regrading, backup and two restores, copy, course reset and deletion of personal data |
| Security | Calibration page and reports opened as teacher, tutor of one group, teacher without a group, student and visitor; broken, invented and very large answers sent to the site |

Not tested: Safari, screen readers in this version, and more than 300 students at the same moment. The figures do not
replace a trial on your own site. The [test
plan](https://github.com/Fliega/moodle-qtype_confidence/blob/main/docs/TEST_PLAN.md) describes all cases, the test data
and the measured times.

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-qtype_confidence/releases) and upload
   it under *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to
   `question/type/confidence` (`public/question/type/confidence` in Moodle 5.1 and later).
2. Open *Site administration > Notifications*, or run `php admin/cli/upgrade.php`, and complete the installation.
3. Optional: review the defaults for new questions, see [Configuration](#configuration).

## Configuration

*Site administration > Plugins > Question types > Confidence*

| Setting | Default | Purpose |
| --- | --- | --- |
| Confidence input | Three levels | Confidence input of new questions |
| Payoff preset | Classic | Payoff preset of new questions |
| Negative marks | Never below zero | How new questions treat negative marks |
| Require confidence | Yes | Whether an answer without a confidence choice counts as incomplete in new questions |
| Show coaching tip | Yes | Whether the feedback tells students how well they judged their answer |

## Scoring

### Payoff matrix

One multiplier for right and one for wrong answers per confidence level:

| Preset | Low | Medium | High |
| --- | --- | --- | --- |
| Classic | 1 / 0 | 1.5 / -0.5 | 2 / -1.5 |
| Gentle | 0.7 / 0 | 0.9 / 0 | 1 / 0 |
| Safety critical | 0.5 / -0.1 | 0.8 / -0.75 | 1 / -2 |
| Custom | own values | own values | own values |

With five levels, the values in between are averages. With the percentage input, values below 67% count as low, 67% to
80% as medium and values above 80% as high. Custom multipliers can range from -10 to 10.

### Quadratic rule

For a stated probability *p* and the highest multiplier *m*, a right answer earns *m* · (1 - (1 - *p*)²) and a wrong one
costs *m* · *p*². With *Credit for honest doubt*, the classic Brier score 1 - (*y* - *p*)² is used instead, stretched
between the lowest and the highest multiplier; *y* is 1 for a right and 0 for a wrong answer. A wrong answer given with
0% confidence then earns the full mark, so this option is meant for practice only.

### Scaling and negative marks

- By default, all multipliers are scaled so that the best outcome is the full mark.
- By default, marks never go below zero, and overconfidence then costs nothing. Negative marks can be allowed. They
  take effect with deferred and immediate feedback; behaviours with several tries never go below zero.
- An answer submitted without a confidence choice is marked with low confidence.

## Calibration

| Group | Confidence | Answer |
| --- | --- | --- |
| Mastery | Sure | Right |
| Blind spot | Sure | Wrong |
| Hesitant | Unsure | Right |
| Aware | Unsure | Wrong |

An answer counts as sure from 50% confidence and as right from half marks.

- **Coaching tip.** The feedback in the review names the group of the answer and gives a short tip. It follows the review
  option *Whether correct*. The net multiplier in the review badge is hidden while the marks are hidden.
- **Confidence calibration page.** Teachers who can view quiz reports find *Confidence calibration* in the course
  navigation, under *More* when space is short. For one quiz at a time, it shows the share of answers in each group, mean
  correctness against mean confidence, a verdict per question and a recommended next step.
- Only finished attempts count, previews do not. Results are cached and rebuilt when attempts change; *Refresh* rebuilds
  them at once.
- With separate groups, teachers without access to all groups see the numbers of their own group only.

## Security and privacy

- The plugin adds no capabilities and no web services. The question bank permissions of Moodle apply, and the calibration
  page needs `mod/quiz:viewreports`. Viewing it logs the event *Confidence calibration viewed*.
- Answers are stored by the Moodle question engine. The cached calibration reports hold totals only, no user data.
- The last used form defaults of an author are stored as user preferences, which the privacy provider exports.

## Backup and restore

Course and activity backups contain the settings, accepted answers, answer feedback files and hints of confidence
questions, and student attempts when user data is included. On restore, questions that already exist unchanged on the
site are reused instead of copied. Values in an edited backup file are checked like form input.

## Accessibility

After moving to the confidence levels with the Tab key, the arrow keys or number keys select a level. Screen readers
announce changes of the possible gain and loss. The interface uses the theme colours and works in dark mode. Behat tests
include automated accessibility checks of the question, the payoff preview and the calibration page.

## Known limitations

- This question type must not be combined with the certainty-based marking behaviours of Moodle, because confidence would
  count twice.
- Attempts cannot be regraded with a version that has another number of inputs or another confidence input.
- The course link to the calibration page appears when a quiz in the course contains a confidence question directly. A
  quiz that draws confidence questions only at random can still be opened from the quiz menu on the page.
- The calibration page includes at most 20,000 answers per quiz and shows a notice when more exist.

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Licensed under the [GNU General Public License v3 or later](LICENSE).
Provided without warranty; use at your own risk.
