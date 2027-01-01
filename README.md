<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Confidence. The same answer, three different marks. A right answer earns 50, 75 or 100 percent, a wrong one 0, minus 25 or minus 75 percent, for a guess, a fairly sure and a certain student."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-qtype_confidence/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/reference.md#scoring"><img src="docs/images/button-scoring.svg" width="222" alt="How marks are calculated"></a>
</p>

Two students write "pneumonia". One knows it, the other guessed. In Confidence, a question type for Moodle 4.5 to 5.3, students give
a short answer and say how sure they are. They see what they can gain and lose before they submit, here with the preset
*Safety critical*:

![A question about diagnosis and treatment, three levels of confidence, and the line: if right 0.8 marks, if wrong minus 0.75 marks](docs/screenshots/student-confidence.png)

> [!NOTE]
> Marks never go below zero unless you allow it. Until you do, a confident mistake costs no more than a wrong guess.
> Minus values, as in both pictures, need *negative marks* and a quiz with deferred or immediate feedback.

### Four kinds of answers

| | Right | Wrong |
|---|---|---|
| **Sure** | Mastery | **Blind spot**: the one to talk about in class |
| **Unsure** | Hesitant: knows more than they think | Aware: knows what to revise |

Students find their group in the review, with a short tip. Teachers get a page for each quiz with the shares, a verdict on every
question and a next step.

<details>
<summary><b>Why not the certainty-based marking of Moodle?</b> That applies to the whole quiz.</summary>

<br>

Here it belongs to one question, next to any other types in the same quiz, and you decide how much it counts. Do not use both
together: confidence would count twice.

</details>

<details>
<summary><b>How much should confidence count?</b> Three presets, or your own values</summary>

<br>

| Share of the mark | Guessing | Fairly sure | Certain |
|---|---|---|---|
| Classic (picture at the top) | 50 / 0 % | 75 / -25 % | 100 / -75 % |
| Gentle | 70 / 0 % | 90 / 0 % | 100 / 0 % |
| Safety critical | 50 / -10 % | 80 / -75 % | 100 / -200 % |

The first figure is for a right answer, the second for a wrong one. Five levels or a percentage with a slider are possible too. The
editing form shows all marks before you save.

</details>

<details>
<summary><b>What can be answered</b>: words, numbers with units, patterns, or two texts at once</summary>

<br>

Every accepted answer can have its own credit and feedback. The two texts, such as diagnosis and treatment, share one confidence.

</details>

<details>
<summary><b>Limits</b>: changing the scale later, and quizzes with random questions</summary>

<br>

- Attempts cannot be regraded with a version that has another number of inputs or another kind of confidence.
- If a quiz draws confidence questions only at random, the course shows no link to the calibration page. Open it from another quiz and
  choose the quiz there.
- The page includes at most 20,000 answers per quiz and says so when there are more.

</details>

**Install:** upload the [ZIP](https://github.com/Fliega/moodle-qtype_confidence/releases), or copy it to `question/type/confidence` (from Moodle 5.1
`public/question/type/confidence`).

## Quality

<details>
<summary>121 unit tests, and two quizzes with 300 students. Not tried on Safari, nor with screen readers in this version.</summary>

<br>

| What | How much (version 1.0.3) |
|---|---|
| Unit tests | 121 tests with 813 checks, Moodle 4.5 and 5.3, each on PostgreSQL and MariaDB |
| Browser tests | 11 scenarios with 194 steps in Chrome, Moodle 4.5 and 5.3, among them accessibility checks |
| JavaScript tests | 9 tests of the confidence input in Node.js 22 |
| Trial (1.0.2) | 300 students, 11 questions of all answer modes, two quizzes with about 300 attempts each, with regrading, backup and restore |
| Security (1.0.2) | opened as teacher, tutor of one group, teacher without a group, student and visitor; broken, invented and very large answers |

Also not tested: more than 300 students at the same moment. The [test
plan](https://github.com/Fliega/moodle-qtype_confidence/blob/main/docs/TEST_PLAN.md) has all cases and measured times.

</details>

---

[Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | [Contribute](CONTRIBUTING.md) | GPL v3 or later, by [Fliega](http://fliega.com), no warranty
