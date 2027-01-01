# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Database: ______  Browser: ______

## Setup

- Moodle 4.5 to 5.3 with PHP 8.1 or later, PostgreSQL or MariaDB, on a site that is only for testing
- The plugin in `question/type/confidence` (from Moodle 5.1 on `public/question/type/confidence`) and installed under
  *Site administration > Notifications*
- *Site administration > Development > Debugging* on DEVELOPER, and `composer install` in the folder of Moodle. The
  script below needs both.
- Chrome or Firefox, and a phone or the phone view of the browser with 390 pixels width

From the folder of Moodle (below `public` from Moodle 5.1 on):

```bash
php question/type/confidence/tests/real/seed.php --students=300 --password=choose-one
```

The script takes about half a minute. It prints the addresses of the quizzes and the names of the people. Delete the
course afterwards to remove everything except the people.

## Test data

| Data | Content |
|---|---|
| Course | "Trial A & B: p<0.05 (confidence)", six separate groups, among them `Lab "B" & <i>co</i>` |
| Students | 300, names such as `<b>Ann</b>`, D'Arcy, 李 and Мария; every fiftieth is in no group |
| `...teacher` | teacher, sees all groups |
| `...tutor` | non-editing teacher, only in `Lab "B" & <i>co</i>` |
| `...nogroup` | non-editing teacher without a group |
| Quiz "Confidence: all kinds" | 11 questions, deferred feedback, one finished attempt per student |
| Quiz "Confidence: several tries" | the same questions, "Interactive with multiple tries" |
| Answers | for each question about 40 % right, 30 % partly right, 20 % wrong, 10 % empty |

| Question | Setting |
|---|---|
| 1 to 5 | text: classic, gentle with five levels, never below zero, own multipliers, optional confidence |
| 6 to 8 | number: quadratic rule with a percentage, credit for honest doubt, payoff matrix with units |
| 9 | pattern |
| 10, 11 | two answers: safety critical; quadratic rule |

## Automatic tests

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite qtype_confidence_testsuite` | no failures, no deprecations |
| One test | `vendor/bin/phpunit --filter test_separate_groups` | no failures |
| JavaScript tests, in the folder of the plugin, Node.js 22.15 or later | `node --test 'tests/js/*.test.mjs'` | `fail 0` |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@qtype_confidence` | all scenarios pass |
| Style | `moodle-plugin-ci phpcs --max-warnings 0 question/type/confidence` | no output |
| JavaScript and styles | `npx grunt amd stylelint` in the plugin | no changes in `amd/build` |

Cases marked (automatic) are also covered by a unit or browser test. Try them by hand after changes to the page.

## Short round

- [ ] TP-01 Preview question 1 as `...teacher`. Type "photosynthesis" and choose "High (certain)". The line below shows
  what the answer earns when right and costs when wrong. (automatic)
- [ ] TP-02 Submit. Full marks and a badge with confidence and result. (automatic)
- [ ] TP-03 The same with a wrong answer: the feedback names a blind spot. (automatic)
- [ ] TP-04 Move to the confidence levels with Tab and press 2. The second level is chosen. (automatic)
- [ ] TP-05 Question 6: move the percentage slider with the arrow keys. The number and the line with the marks follow.
  (automatic)
- [ ] TP-06 Edit question 1 and choose "Safety critical". The preview of the payoff changes at once. (automatic)
- [ ] TP-07 *More > Confidence calibration* in the course shows four groups of answers and one row per question.
  (automatic)
- [ ] TP-08 Export the category as Moodle XML and import it into another quiz. The preview looks the same.
- [ ] TP-09 Open an attempt with 390 pixels width. All levels fit and can be tapped.
- [ ] TP-10 Switch Moodle 5.3 to dark colours. The number in the chosen level is white on blue.
- [ ] TP-11 Look at the browser console on the attempt, the review, the form and the calibration page. No errors.
- [ ] TP-12 English site, question 2: answer `9,81`. *Check* shows "Enter a number such as 1234.5", no try is used. `9.81` is
      right. In German the other way round. (automatic)
- [ ] TP-69 On Moodle 4.5, open the calibration page and a review with 390 and with 1366 pixels width. The verdict is a
  coloured badge, the four groups have coloured frames with space between them, and "Answers", "Correct" and
  "Confidence" stand apart.

## Answering, as a student

- [ ] TP-20 Question 1, classic payoff: right with low, medium and high confidence. 0.5, 0.75 and 1 mark. (automatic)
- [ ] TP-21 Question 1: wrong with high confidence. With negative marks allowed -0.75, otherwise 0. (automatic)
- [ ] TP-22 Question 1: an answer without a confidence level. The quiz asks for the level; when submitted anyway, it
  counts as low.
- [ ] TP-23 Question 2 "five levels": the values between low, medium and high are averages.
- [ ] TP-24 Question 3 "never below zero": sure and wrong gives 0.
- [ ] TP-25 Question 5 "confidence is optional": an answer without a level is complete.
- [ ] TP-26 Question 7 "credit for honest doubt": a wrong answer with 0 % confidence earns full marks. (automatic)
- [ ] TP-27 Question 8 "with units": a number without its unit is not right.
- [ ] TP-28 Question 9 "Pattern": the name `Pattern "A & B": p<0.05` appears as typed in the attempt overview for
  teachers.
- [ ] TP-29 Question 11 "Two answers": both fields have their labels `Diagnose & "Befund"` and `治疗`; one wrong answer
  with full confidence gives 0.
- [ ] TP-30 Leave the page and return, then reload. Answer and level are there.
- [ ] TP-31 Type `<img src=x onerror=alert(1)>` as answer. It appears as text in the review and in all reports.
- [ ] TP-32 Quiz "several tries": wrong answer, *Check*, *Try again*. The level can be changed; the mark never goes
  below zero. (automatic)
- [ ] TP-33 Choose a confidence and no answer, go to the next page and back. The confidence is kept, the question is not yet
      answered, the history shows "[High (certain)]". (automatic)
- [ ] TP-34 Slider: click on the handle without moving it. The level counts as chosen. (automatic)
- [ ] TP-35 Hand in, go back in the browser. The text about marks fits the level that is shown.

## Review and review options

- [ ] TP-40 Switch off "Whether correct" in the quiz. The coaching tip is gone. (automatic)
- [ ] TP-41 Switch off "Marks". The net multiplier in the badge is gone. (automatic)
- [ ] TP-42 Switch off "Right answer". The right answer is neither on the page nor in its source.
- [ ] TP-43 Switch off the coaching tip in the question. No tip in any review. (automatic)
- [ ] TP-44 Interactive with several tries: wrong first, right second. The badge shows no marks that differ from those of the
      question. (automatic)

## Calibration page

- [ ] TP-50 As `...teacher`, choose "Confidence: all kinds". The numbers of the four groups add up to the number of
  answers.
- [ ] TP-51 Finish one more attempt and open the page again. The number grows; *Refresh* is not needed.
- [ ] TP-52 As `...tutor`: only the numbers of the own group. Another group in the address is ignored. (automatic)
- [ ] TP-53 As `...nogroup`: a note that a group is needed, no numbers. (automatic)
- [ ] TP-54 As a student or without a login: the page is refused. (automatic)
- [ ] TP-55 Hide the quiz. Teachers still find it on the page.
- [ ] TP-56 Form, two inputs: label `p<0.05 & n>3`. It appears unchanged in the attempt, tags are removed. (automatic)
- [ ] TP-57 Form on an English site: tolerance `0,1` is refused. (automatic)

## Authoring, reports and copies, as a teacher

- [ ] TP-60 Create a question with "Custom" multipliers. Values below -10 or above 10 are refused.
- [ ] TP-61 Edit and save each of the 11 questions without a change. The XML export is the same as before.
- [ ] TP-62 Responses report: answer and level stand together, as in "photosynthesis [High (certain)]".
- [ ] TP-63 Change the right answer, save, and regrade. The marks follow.
- [ ] TP-64 Change the confidence input from three levels to a percentage and regrade. It is refused with an
  explanation. (automatic)
- [ ] TP-65 Duplicate the quiz. The copy has 11 questions and no attempts.
- [ ] TP-66 Back up the course with users and restore it. Attempts, marks and levels are the same. (automatic)
- [ ] TP-67 Choose "Deferred feedback with CBM" for a quiz. The README advises against it, because confidence counts
  twice.
- [ ] TP-68 Open a question as `...tutor`. The editing form is refused.

## Real test

300 students, 11 questions, 298 or more finished attempts per quiz.

1. Run the script. Open the calibration page and the quiz reports as teacher, tutor and the teacher without a group.
2. Answer both quizzes yourself, once with the mouse, once with the keyboard only, once on a phone.
3. Answer a quiz that also contains other question types on the same page. The number keys act only on the focused
   question.
4. Regrade everything without a change. No mark may differ.
5. Back up the course with all attempts, restore it, and compare the calibration page of both courses.

| Measured with version 1.0.2 | Result | Limit |
|---|---|---|
| Review of 11 questions | 0.2 s, 79 database reads | 1.5 s |
| Editing form | 0.3 s, 225 database reads | 2 s |
| Calibration page, 298 students | 0.2 s, 58 database reads | 2 s |
| Calibration page, one group of 49 | 0.2 s, 58 database reads | 2 s |
| Responses report, 30 rows of 298 | 0.3 s | 3 s |
| Statistics, calculated anew from 298 attempts | 0.6 s | 10 s |
| 298 attempts with 11 answers each, submitted and graded | 16 s | 60 s |
| Backup and two restores with 298 attempts | under 50 s | 3 minutes |

Moodle 5.3, PHP 8.4, PostgreSQL, December 2026, one computer for server, database and browser.

## Tracing a problem

- Answers are in the table `question_attempt_step_data`: `answer` (or one field per input) and `confidence`. The
  settings of a question are in `qtype_confidence_options`.
- A mark looks wrong: calculate it with the tables under *Scoring* in the README. Look at the setting for negative marks
  and at the behaviour of the quiz first.
- The calibration page shows old numbers: press *Refresh*, then purge the caches.
- The link to the page is missing: the course needs a quiz with a confidence question that is not only drawn at random.
- A report needs the version of the plugin, Moodle and the browser, the question as Moodle XML, the answer with its
  level, and the messages of the browser console.
