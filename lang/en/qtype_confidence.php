<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings of the confidence question type.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addmoreanswers'] = 'Add {no} more answers';
$string['answermode'] = 'Answer mode';
$string['answermode_help'] = 'How the answer is checked before confidence is taken into account.

* Text: matches words or phrases. Use * for any characters and \\* for a real asterisk.
* Number: accepts numbers within a tolerance, with units if you like.
* Pattern: the whole answer has to match a regular expression, written without delimiters.
* Two answers: two text inputs that share one confidence choice, for example a diagnosis and its treatment. Each input counts for half.';
$string['answermodemultiblank'] = 'Two answers';
$string['answermodenumerical'] = 'Number';
$string['answermoderegex'] = 'Pattern (regular expression)';
$string['answermodetext'] = 'Text';
$string['answerno'] = 'Answer {$a}';
$string['answersettings'] = 'Answer';
$string['blankdefault'] = 'Answer {$a}';
$string['blanklabel'] = 'Label of input {$a}';
$string['blankno'] = 'Input';
$string['briermax'] = 'Highest multiplier';
$string['briermax_help'] = 'Multiplier of the question mark for a right answer given with 100% confidence.';
$string['briermin'] = 'Lowest multiplier';
$string['briermin_help'] = 'Multiplier of the question mark for a wrong answer given with 100% confidence.';
$string['cachedef_calibration'] = 'Calibration reports of quizzes';
$string['calibrationaccuracy'] = 'Correct';
$string['calibrationaware'] = 'Aware of uncertainty (low confidence, wrong)';
$string['calibrationblindspot'] = 'Blind spot (high confidence, wrong)';
$string['calibrationbuilt'] = 'Updated {$a}';
$string['calibrationbyquestion'] = 'By question';
$string['calibrationconfidence'] = 'Confidence';
$string['calibrationempty'] = 'No finished attempt has answered a confidence question yet.';
$string['calibrationfootnote'] = 'Correct is the mean grade of the answers before confidence is applied. Confidence is the mean probability the students stated. An answer counts as confident from 50% and as right from half marks.';
$string['calibrationgroups'] = 'Calibration groups';
$string['calibrationhesitant'] = 'Hesitant (low confidence, right)';
$string['calibrationmastery'] = 'Mastery (high confidence, right)';
$string['calibrationnextaction'] = 'Next recommended action';
$string['calibrationnoquiz'] = 'This course has no quiz with confidence questions that you can view reports for.';
$string['calibrationreport'] = 'Confidence calibration';
$string['calibrationresponses'] = 'Answers';
$string['calibrationshortaware'] = 'Aware';
$string['calibrationshortblindspot'] = 'Blind spot';
$string['calibrationshorthesitant'] = 'Hesitant';
$string['calibrationshortmastery'] = 'Mastery';
$string['calibrationteacheraware'] = 'Unsure and wrong. Students know where their gaps are, so revision will land well.';
$string['calibrationteacherblindspot'] = 'Sure but wrong. These answers point to misconceptions that students do not notice.';
$string['calibrationteacherhesitant'] = 'Right but unsure. Students know more than they trust; tell them so.';
$string['calibrationteachermastery'] = 'Sure and right. Knowledge that students can rely on.';
$string['calibrationtruncated'] = 'Only the first {$a} answers are included.';
$string['calibrationverdict'] = 'Verdict';
$string['coachaware'] = 'You knew you were unsure, and that kept the cost low. Close the gap by going back over this topic.';
$string['coachblindspot'] = 'You were sure, but the answer was wrong. This is the costliest kind of mistake: read the feedback and work out what made you feel certain.';
$string['coachheading'] = 'Your calibration: {$a}';
$string['coachhesitant'] = 'You were right but unsure. You know more here than you think, so trust yourself a little more next time.';
$string['coachmastery'] = 'You were sure and right. Keep checking that your certainty rests on reasons you could explain.';
$string['confidencedefaulted'] = '{$a} (no choice made)';
$string['confidencehotkeys'] = 'Use the arrow keys or the number keys 1 to {$a} to choose.';
$string['confidencepercent'] = 'How sure are you, in percent?';
$string['confidencequestion'] = 'How sure are you?';
$string['confidencesettings'] = 'Confidence and scoring';
$string['confidenceslider'] = 'Confidence slider';
$string['confidenceui'] = 'Confidence input';
$string['confidenceui_desc'] = 'Confidence input of new questions.';
$string['confidenceui_help'] = 'How students state their confidence.

* Three levels: quick to use, good for timed exams.
* Five levels: finer steps from 20% to 100%.
* Percentage: any value from 0% to 100%. With the payoff matrix, values below 67% count as low, 67% to 80% as medium and values above 80% as high.';
$string['confidenceuislider'] = 'Percentage';
$string['confidenceuitiers3'] = 'Three levels';
$string['confidenceuitiers5'] = 'Five levels';
$string['correctansweris'] = 'The right answer is: {$a}';
$string['doubtcredit'] = 'Credit for honest doubt';
$string['doubtcredit_help'] = 'If yes, wrong answers also earn marks when the student was not confident. This is the classic Brier score. A wrong answer given with 0% confidence then earns the full mark, so use it only for practice.

If no, wrong answers never earn marks. In both cases students do best on average by stating their true confidence, as long as negative marks are allowed.';
$string['errorbriermax'] = 'Enter a number above 0 and up to {$a}.';
$string['errorbriermin'] = 'Enter a number that is lower than the highest multiplier and not below -{$a}.';
$string['errormodelanswer'] = 'The model answer does not earn full credit with the answers above.';
$string['errornoanswer'] = 'Enter an answer, or clear the grade and the feedback.';
$string['errornofullmark'] = 'At least one answer needs a grade of 100%.';
$string['errornofullmarkblank'] = 'Input {$a} needs at least one answer with a grade of 100%.';
$string['errornotanumber'] = 'Enter a plain number without a unit, or * for any other number.';
$string['errorpattern'] = 'This is not a valid regular expression.';
$string['errorpayoffnone'] = 'At least one right answer has to earn more than 0.';
$string['errorpayoffnumber'] = 'Enter two numbers between -{$a} and {$a}.';
$string['errorpayofforder'] = 'A right answer must not earn less than 0 or less than a wrong answer.';
$string['errortolerance'] = 'Enter a number that is 0 or higher.';
$string['errorunits'] = 'Enter one unit per line as "unit = multiplier", with multipliers above 0.';
$string['eventcalibrationviewed'] = 'Confidence calibration viewed';
$string['floormode'] = 'Negative marks';
$string['floormode_desc'] = 'How new questions treat negative marks.';
$string['floormode_help'] = '* Never below zero: the mark stays between 0 and the full mark. Overconfidence then costs nothing.
* Allowed: a negative mark lowers the total of the quiz. This works with deferred and immediate feedback. Behaviours with several tries never go below zero.';
$string['floormodenegative'] = 'Allowed';
$string['floormodezero'] = 'Never below zero';
$string['gradingmethod'] = 'Scoring';
$string['gradingmethod_help'] = '* Payoff matrix: one multiplier for right and one for wrong answers per confidence level.
* Quadratic rule: a smooth curve on which students do best by stating their true confidence.';
$string['gradingmethodbrier'] = 'Quadratic rule (Brier)';
$string['gradingmethodmatrix'] = 'Payoff matrix';
$string['modelanswer'] = 'Model answer';
$string['modelanswer_help'] = 'Shown as the right answer in the review. Useful for patterns and wildcards, which students cannot read as an answer. Without it, the first answer with a grade of 100% is shown; for patterns, nothing is shown.';
$string['normalise'] = 'Scale to full mark';
$string['normalise_help'] = 'If yes, all multipliers are divided by the highest one, so that a right answer given with the highest confidence earns exactly the full mark. If no, the multipliers are used as they are. Multipliers above 1 then give more than the full mark, or are cut off at the full mark when negative marks are not allowed.';
$string['payoffright'] = 'Right';
$string['payoffrow'] = 'Level {$a}';
$string['payoffrow_help'] = 'Multipliers of the question mark for right and wrong answers at this level of confidence. Level 1 is the lowest.';
$string['payoffsimulator'] = 'Payoff preview';
$string['payoffwrong'] = 'Wrong';
$string['pleasechooseconfidence'] = 'Please choose how sure you are.';
$string['pleaseenterananswer'] = 'Please enter an answer.';
$string['pleaseenterbothanswers'] = 'Please fill in both answers.';
$string['pleaseenternumber'] = 'Enter a number such as 1234{$a}5, without a separator between the thousands.';
$string['pluginname'] = 'Confidence';
$string['pluginname_help'] = 'Students give a short answer and say how sure they are. The mark depends on both, so knowing what you know pays off and confident errors stand out.';
$string['pluginnameadding'] = 'Adding a confidence question';
$string['pluginnameediting'] = 'Editing a confidence question';
$string['pluginnamesummary'] = 'A short answer, number or pattern combined with a confidence choice. Right answers earn more with high confidence, wrong ones can cost more.';
$string['preset'] = 'Payoff preset';
$string['preset_desc'] = 'Payoff preset of new questions.';
$string['preset_help'] = 'Multipliers of the question mark for low, medium and high confidence, right / wrong:

* Classic: 1 / 0, 1.5 / -0.5, 2 / -1.5
* Gentle: 0.7 / 0, 0.9 / 0, 1 / 0
* Safety critical: 0.5 / -0.1, 0.8 / -0.75, 1 / -2
* Custom: your own values

With five levels, the values in between are averages.';
$string['presetcustom'] = 'Custom';
$string['presetgardner'] = 'Classic (certainty-based)';
$string['presetgentle'] = 'Gentle (no penalty)';
$string['presetsafety'] = 'Safety critical (severe penalty)';
$string['privacy:preference:answermode'] = 'The answer mode last used for a confidence question.';
$string['privacy:preference:confidenceui'] = 'The confidence input last used for a confidence question.';
$string['privacy:preference:defaultmark'] = 'The default mark last used for a confidence question.';
$string['privacy:preference:floormode'] = 'The setting for negative marks last used for a confidence question.';
$string['privacy:preference:gradingmethod'] = 'The scoring last used for a confidence question.';
$string['privacy:preference:penalty'] = 'The penalty for each incorrect try last used for a confidence question.';
$string['privacy:preference:preset'] = 'The payoff preset last used for a confidence question.';
$string['privacy:preference:requireconfidence'] = 'Whether the last confidence question required a confidence choice.';
$string['recommendblindspot'] = 'Calibration is good overall, but "{$a->name}" had many confident errors ({$a->percent}). It may hide a misconception.';
$string['recommendcalibrated'] = 'Students judge their own knowledge well. No question needs special attention.';
$string['recommendoverconfident'] = 'Students are more confident than correct. Start with "{$a->name}": {$a->percent} of its answers were confident and wrong.';
$string['recommendunderconfident'] = 'Students know more than they believe. Show them their right but unsure answers, starting with "{$a->name}" ({$a->percent}).';
$string['regradeissueconfidence'] = 'The confidence input was changed.';
$string['regradeissueinputs'] = 'The number of inputs was changed.';
$string['requireconfidence'] = 'Require confidence';
$string['requireconfidence_desc'] = 'Whether new questions ask for a confidence choice before an answer counts as complete.';
$string['requireconfidence_help'] = 'If yes, an answer without a confidence choice is shown as incomplete. If the student submits it anyway, or if you choose no, it is marked with low confidence.';
$string['reviewconfidence'] = 'Confidence: {$a}';
$string['reviewmarks'] = '{$a->mark} of {$a->max} marks';
$string['reviewmultiplier'] = 'Net multiplier: {$a}';
$string['riskmarks'] = '{$a} marks';
$string['riskpercent'] = '{$a}% of the mark';
$string['riskpill'] = 'If right: {$a->right} | If wrong: {$a->wrong}';
$string['riskpillfallback'] = 'No choice counts as {$a}.';
$string['riskpillrequired'] = 'Choose how sure you are to see what you can gain or lose.';
$string['settingsdefaults'] = 'Defaults for new questions';
$string['settingsdefaults_desc'] = 'Teachers can change these values in every question.';
$string['settingsreview'] = 'Review';
$string['showcoaching'] = 'Show coaching tip';
$string['showcoaching_desc'] = 'Whether the feedback in the review tells students how well they judged their answer, with a tip for each calibration group.';
$string['simulatorconfidence'] = 'Confidence';
$string['simulatorcustomise'] = 'Edit these values';
$string['simulatorhelp'] = 'Marks at the default mark, updated as you change the settings. Partly right answers fall in between.';
$string['simulatorinvalid'] = 'Fix the multipliers to see the preview.';
$string['simulatorright'] = 'If right';
$string['simulatorwrong'] = 'If wrong';
$string['tiers3level1'] = 'Low (guessing)';
$string['tiers3level2'] = 'Medium (fairly sure)';
$string['tiers3level3'] = 'High (certain)';
$string['tiers5level1'] = 'Pure guess (20%)';
$string['tiers5level2'] = 'Unsure (40%)';
$string['tiers5level3'] = 'Fairly sure (60%)';
$string['tiers5level4'] = 'Very sure (80%)';
$string['tiers5level5'] = 'Certain (100%)';
$string['tolerance'] = 'Tolerance';
$string['tolerance_help'] = 'Largest accepted distance from the right number, in the unit of the answer. With 9.81 and a tolerance of 0.01, answers from 9.80 to 9.82 are right.';
$string['unitmode'] = 'Units';
$string['unitmode_help'] = 'Whether students may or have to add a unit. Without units, only plain numbers are accepted.';
$string['unitmodenone'] = 'No units';
$string['unitmodeoptional'] = 'Optional';
$string['unitmoderequired'] = 'Required';
$string['units'] = 'Accepted units';
$string['units_help'] = 'One unit per line as "unit = multiplier". Start with the unit your answers are given in.

The multiplier says how many of the unit make one base unit, as in the numerical question type. If the answer is given in W, enter:

W = 1<br />kW = 0.001';
$string['upgradefieldsadded'] = 'Table {$a->table} was missing fields ({$a->fields}). They were added with their default values.';
$string['upgradetablecreated'] = 'Table {$a} was missing and has been created.';
$string['upgradetablerebuilt'] = 'Table {$a->table} was missing fields ({$a->fields}) from an earlier build. It was rebuilt and {$a->rows} records were copied into it. The old table is kept as {$a->legacy} until the plugin is uninstalled.';
$string['usecase'] = 'Case sensitive';
$string['verdictcalibrated'] = 'Well calibrated';
$string['verdictoverconfident'] = 'Overconfident';
$string['verdictunderconfident'] = 'Underconfident';
