# Listing for the Moodle Marketplace

## Name

Confidence: certainty-based marking question type

## Short summary

Certainty-based marking for single quiz questions: students give a short answer or a number and say how sure they are. Being sure and right earns most. Marked automatically, with a calibration page for teachers. For Moodle 4.5 to 5.3.

## Description

Would you give the same mark to a student who knows the right dose and to one who has guessed it? A normal quiz question does, because it cannot tell them apart.

Confidence is a question type for the Moodle quiz that asks for two things: the answer, and how sure the student is. Both count. It is used where a confident mistake is worse than an honest "I don't know", for example in medicine, nursing or engineering, and by teachers who want students to judge themselves better.

**Four marks at stake**

Take a question worth 4 marks with the preset Classic, and allow negative marks.

- Certain: 4 marks if right, minus 3 if wrong
- Fairly sure: 3 marks if right, minus 1 if wrong
- Guessing: 2 marks if right, nothing lost if wrong

Students see these figures below their choice before they submit. If you do the sums, "certain" is worth it only for somebody who is right more than two times out of three. That is the idea: the best strategy is to say what you really think.

**The setting you should think about first**

When you install the plugin, marks do not go below zero. That is friendly, but with Classic it means that a wrong answer costs the same at every level, and a clever student will always click on "certain". For real certainty-based marking, allow negative marks in the question and use a quiz with deferred or immediate feedback. Do a practice quiz before it counts, and explain the rules.

There is a gentle preset without minus values and a strict one for safety questions. You can also enter your own values, or let students set a percentage with a slider.

**Sure and wrong**

These are the answers you want to hear about. For each quiz, the page Confidence calibration shows how many answers were sure and right, unsure but right, unsure and wrong, or sure and wrong. The last group is called Blind spot. If one question has many of them, the class has probably learned something wrong, and that is worth ten minutes of the next lesson. The page shows totals and no names.

Students find their own group in the review, with a short tip.

**Which answers can it check?**

Words and phrases, numbers with tolerance and unit, patterns for codes, or two texts that belong together, such as diagnosis and treatment. It has no multiple choice.

**Moodle already has certainty-based marking. Why this?**

The one in Moodle is a behaviour of the whole quiz. Here the choice belongs to a single question, which can stand next to any other type. Do not use both in one quiz, because confidence would count twice.

**Where it gets awkward**

If you change the number of answer boxes or the kind of scale after students have answered, those attempts cannot be regraded. If your quiz picks confidence questions only at random, the course has no link to the calibration page; open it from another quiz and select the right one there. There is no support for the Moodle app. I tried it with 300 test students in Chrome, not in Safari.

**Requirements**

It builds on the question types short answer (qtype_shortanswer) and numerical (qtype_numerical). Both are part of Moodle, so you have nothing else to install. Set the defaults for new questions under Site administration > Plugins > Question types > Confidence. Whoever may see quiz reports can open the calibration page; with separate groups, only for their own.

**Privacy in short**

Answer and confidence are saved in the quiz attempt and are exported and deleted with it. The figures for the calibration page contain no personal data. The plugin keeps the last form settings of each author and sends nothing to other services.

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. Confidence. The same answer, three different marks. A right answer earns 50, 75 or 100 percent, a wrong one 0, minus 25 or minus 75 percent, for a guess, a fairly sure and a certain student.
2. A quiz question about a patient. Besides the answer, the learner says how sure they are and sees what a right or a wrong answer would bring.
3. The same with a slider: an answer in metres per second squared, 85 percent sure, and the marks for right and wrong.
4. The report groups all answers: sure and right, sure but wrong, unsure but right, unsure and wrong. It names the question with the most confident errors.
5. The settings for teachers: three levels of confidence and a table with the marks each level gives for a right and a wrong answer.

## Tags

certainty-based marking, confidence, CBM, question type, metacognition, self-assessment, misconceptions, quiz

## Links

- Source code: https://github.com/Fliega/moodle-qtype_confidence
- Documentation: https://github.com/Fliega/moodle-qtype_confidence#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_confidence/issues
