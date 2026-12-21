# Confidence

A question type for Moodle in which students give a short answer and say how sure they are. The mark depends on both.

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
[![Moodle Plugin CI](https://github.com/Fliega/moodle-qtype_confidence/actions/workflows/ci.yml/badge.svg)](https://github.com/Fliega/moodle-qtype_confidence/actions/workflows/ci.yml)
![License GPL v3](https://img.shields.io/badge/license-GPL%20v3-blue)

Moodle can already ask for certainty, but only for a whole quiz at once. With `qtype_confidence` you choose it per question,
next to any other question type, and decide what confidence is worth.

> This is an early development version (alpha). Test it on a staging site before using it in real exams.

## Answer modes

| Mode | Checks | Example |
|---|---|---|
| Text | words and phrases, with `*` as wildcard | Definitions, clinical terms |
| Number | value within a tolerance, with units if you like | 9.81 m/s^2 |
| Pattern | a regular expression for the whole answer | Formulas, codes |
| Two answers | two texts that share one confidence choice | Diagnosis and treatment |

Every answer can have its own credit and feedback.

## Scoring

**Payoff matrix.** One multiplier for right and one for wrong answers per confidence level:

| Preset | Low | Medium | High |
|---|---|---|---|
| Classic | 1 / 0 | 1.5 / -0.5 | 2 / -1.5 |
| Gentle | 0.7 / 0 | 0.9 / 0 | 1 / 0 |
| Safety critical | 0.5 / -0.1 | 0.8 / -0.75 | 1 / -2 |
| Custom | your values | your values | your values |

**Quadratic rule.** For a stated probability *p* and the highest multiplier *m*, a right answer earns *m* · (1 - (1 - *p*)²)
and a wrong one costs *m* · *p*². With *Credit for honest doubt*, the classic Brier score 1 - (*y* - *p*)² is used instead,
stretched between the lowest and the highest multiplier. A wrong answer given with 0% confidence then earns the full mark.

By default all multipliers are scaled so that the best outcome is the full mark, and marks never go below zero. Allow
negative marks if overconfidence should cost something. That works with deferred and immediate feedback.

## Requirements

- Moodle 4.5 LTS to 5.3, with the PHP version that Moodle release needs.
- The short answer and numerical question types, which are part of Moodle.

## Installation

1. Copy the plugin to `question/type/confidence`. On Moodle 5.1 and later that is `public/question/type/confidence`.
2. Visit *Site administration > Notifications*, or run `php admin/cli/upgrade.php`.
3. Optional: review *Site administration > Plugins > Question types > Confidence*.

## Capabilities, web services and privacy

The plugin adds no capabilities and no web services; the question bank permissions of Moodle apply. It stores the last used
form defaults of an author as user preferences, which the privacy provider exports. Answers are stored by the question
engine of Moodle.

## Backup and restore

Course and activity backups contain the settings, accepted answers, answer feedback files and hints of confidence
questions, and student attempts when user data is included. On restore, questions that already exist unchanged on the site
are reused instead of copied. Values in an edited backup file are checked like form input.

## Limitations

- Do not combine this question type with the certainty-based marking behaviours of Moodle. Confidence would count twice.
- Attempts cannot be regraded with a version that has another number of inputs or another confidence input.

## Contributing and support

See [CONTRIBUTING.md](CONTRIBUTING.md), [SUPPORT.md](SUPPORT.md) and [SECURITY.md](SECURITY.md). Changes are listed in [CHANGELOG.md](CHANGELOG.md).

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Released under the [GNU GPL v3 or later](LICENSE). Use at your own risk.
