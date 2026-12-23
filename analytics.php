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
 * Confidence calibration of the quizzes in a course.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

use qtype_confidence\event\calibration_viewed;
use qtype_confidence\local\calibration_report;
use qtype_confidence\local\hook_callbacks;
use qtype_confidence\output\calibration_view;

$courseid = required_param('id', PARAM_INT);
$cmid = optional_param('cmid', 0, PARAM_INT);
$refresh = optional_param('refresh', false, PARAM_BOOL);

$course = get_course($courseid);
require_login($course);
$coursecontext = context_course::instance($course->id);

// Quizzes with confidence questions that the user may analyse. A quiz that draws them only at random can be opened by id.
$modinfo = get_fast_modinfo($course);
$quizids = calibration_report::quizzes_in_course((int)$course->id);
$cms = [];
foreach ($modinfo->get_instances_of('quiz') as $quizid => $item) {
    if ($item->uservisible && in_array((int)$quizid, $quizids, true) && has_capability('mod/quiz:viewreports', $item->context)) {
        $cms[(int)$item->id] = $item;
    }
}
if ($cmid && !isset($cms[$cmid])) {
    $item = $modinfo->get_cm($cmid);
    if ($item->modname !== 'quiz' || !$item->uservisible) {
        throw new moodle_exception('invalidcoursemodule');
    }
    require_capability('mod/quiz:viewreports', $item->context);
    $cms[(int)$item->id] = $item;
}
if (!$cms) {
    require_capability('mod/quiz:viewreports', $coursecontext);
}
$cm = $cms[$cmid] ?? (reset($cms) ?: null);

$baseurl = new moodle_url('/question/type/confidence/analytics.php', ['id' => $course->id]);
$url = $cm ? new moodle_url($baseurl, ['cmid' => $cm->id]) : $baseurl;
$title = get_string('calibrationreport', 'qtype_confidence');
$PAGE->set_url($url);
$PAGE->set_pagelayout('report');
$PAGE->set_title($cm ? $title . moodle_page::TITLE_SEPARATOR . $cm->get_formatted_name() : $title);
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $coursecontext]));
$PAGE->set_secondary_active_tab(hook_callbacks::NODE_KEY);
$PAGE->navbar->add($title, $baseurl);

$groupid = $cm ? calibration_report::visible_group($cm) : null;
if ($cm && $refresh) {
    require_sesskey();
    calibration_report::purge((int)$cm->instance, (int)$groupid);
    redirect($url);
}

if (!$cm) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    echo $OUTPUT->notification(get_string('calibrationnoquiz', 'qtype_confidence'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

$options = [];
foreach ($cms as $item) {
    $options[(new moodle_url($baseurl, ['cmid' => $item->id]))->out(false)] = $item->get_formatted_name();
}
$select = new url_select($options, $url->out(false), null, 'qconf-quizselect');
$select->set_label(get_string('modulename', 'quiz'), ['class' => 'me-2']);
$quizselect = $OUTPUT->render($select) . groups_print_activity_menu($cm, $url, true);

if ($groupid === null) {
    // Separate groups, and the user is in none of them.
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    echo $quizselect;
    echo $OUTPUT->notification(get_string('notingroup'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

$report = calibration_report::for_quiz((int)$cm->instance, calibration_report::MAX_RESPONSES, $groupid);
calibration_viewed::create(['context' => $cm->context, 'objectid' => (int)$cm->instance])->trigger();

$refreshbutton = new single_button(new moodle_url($url, ['refresh' => 1]), get_string('refresh'), 'post');
$view = new calibration_view($report, $cm->context, $quizselect, $OUTPUT->render($refreshbutton));

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo $OUTPUT->render_from_template('qtype_confidence/calibration_report', $view->export_for_template($OUTPUT));
echo $OUTPUT->footer();
