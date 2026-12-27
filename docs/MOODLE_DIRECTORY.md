# Listing for the Moodle plugins directory

## Name

Confidence: certainty-based marking question type

## Short summary

Certainty-based marking for single quiz questions in Moodle 4.5 to 5.3: students give a short answer or number and state how sure they are. Marked automatically, with a calibration page for teachers.

## Description

Two students give the right dose. One knew it, the other guessed. Both get full marks, and the teacher cannot tell them apart. A third student is certain of a wrong dose, which is the case you would most like to hear about.

This question type asks for the answer and for the confidence behind it, and lets both decide the mark.

### An example with the Classic preset

There are three levels: low, medium and high. A right answer earns 50, 75 or 100 percent of the mark. A wrong answer earns nothing by default. If you allow negative marks, a wrong answer costs nothing at low confidence, 25 percent at medium and 75 percent at high. The possible gain and loss are shown under the choice before the student submits.

Other presets are Gentle, which has no penalty, and Safety critical, which has a severe one. You can enter your own values or use a quadratic scoring rule. Confidence can also be given in five levels or as a percentage with a slider.

### Answers it can check

- A word or phrase, with wildcards
- A number with a tolerance, and units if required
- A pattern, written as a regular expression, for codes or formulas
- Two texts with one confidence choice, such as diagnosis and treatment

All of these are marked automatically. Several accepted answers can carry their own credit and feedback. Multiple choice and essay answers are not offered.

### Four groups that help with revision

In the review, each answer is placed in one of four groups: Mastery (sure and right), Hesitant (unsure but right), Aware (unsure and wrong) or Blind spot (sure but wrong). An optional tip tells the student what this means for their revision.

Teachers get the same view for a whole quiz. The page Confidence calibration in the course navigation shows the share of each group, compares confidence with correct answers, and names the question to discuss first. A large Blind spot group often points to a misconception in the class.

### Use it for one question or for all

The choice belongs to the question, so a quiz can mix confidence questions with any other type. Do not combine it with the certainty-based marking behaviours of the Moodle quiz, because confidence would then count twice.

### Getting ready

1. Install the plugin. It uses the short answer and numerical question types that come with Moodle.
2. Choose the defaults under Site administration > Plugins > Question types > Confidence: number of levels, preset, negative marks and coaching tip.
3. Create a question of the type Confidence in a question bank. The payoff preview in the form shows the marks for every combination.
4. Explain the scoring to students and give them a practice quiz before it counts.

### Who sees the calibration

The plugin adds no new permissions. The calibration page is open to people who may view quiz reports (`mod/quiz:viewreports`), which by default are teachers, non-editing teachers and managers. With separate groups, a teacher without access to all groups sees figures for their own groups only. The page shows totals and no names.

### Privacy and GDPR

Answers and confidence choices are stored as part of the quiz attempt, so Moodle's normal export and deletion cover them. Saved calibration figures contain no personal data. The form settings an author last used are kept as preferences and included in Privacy API exports. No external service is used.

### Limits

- With the default setting, marks never go below zero, so overconfidence has no cost beyond the lost mark.
- Negative marks work with deferred and immediate feedback. Behaviours with several tries stop at zero.
- The calibration page reads up to 20,000 answers per quiz and says so when there are more.
- After attempts exist, changing the number of answer boxes or the kind of confidence input prevents regrading.

## Tags

certainty-based marking, confidence, CBM, question type, metacognition, self-assessment, misconceptions, quiz

## Links

- Source code: https://github.com/Fliega/moodle-qtype_confidence
- Documentation: https://github.com/Fliega/moodle-qtype_confidence#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_confidence/issues
