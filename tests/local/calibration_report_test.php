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

declare(strict_types=1);

namespace qtype_confidence\local;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_confidence\evaluator\calibration_helper;
use qtype_confidence\output\calibration_view;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

#[CoversClass(calibration_report::class)]
#[CoversClass(calibration_stats::class)]
#[CoversClass(calibration_view::class)]
/**
 * Tests for the quiz calibration report.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\local\calibration_report
 * @covers \qtype_confidence\local\calibration_stats
 * @covers \qtype_confidence\output\calibration_view
 */
final class calibration_report_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Quiz with one confidence question. */
    private \stdClass $quiz;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $questions = $generator->get_plugin_generator('core_question');
        $this->course = $generator->create_course();
        $this->quiz = $generator->create_module('quiz', [
            'course' => $this->course->id,
            'preferredbehaviour' => 'deferredfeedback',
        ]);
        $category = $questions->create_question_category();
        $question = $questions->create_question('confidence', 'text', ['category' => $category->id, 'name' => 'Plants']);
        quiz_add_quiz_question($question->id, $this->quiz);
        \mod_quiz\quiz_settings::create((int)$this->quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    }

    /**
     * Finishes an attempt of a new student.
     *
     * @param string $answer Answer.
     * @param string $confidence Confidence level.
     * @param bool $finish Whether to finish the attempt.
     * @return \stdClass Attempt.
     */
    private function attempt(string $answer, string $confidence, bool $finish = true): \stdClass {
        /** @var \mod_quiz_generator $quizgenerator */
        $quizgenerator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $user = $this->getDataGenerator()->create_and_enrol($this->course);
        // Attempts started by a user who can preview the quiz would count as previews.
        $this->setUser($user);
        $attempt = $quizgenerator->create_attempt($this->quiz->id, $user->id);
        $quizgenerator->submit_responses($attempt->id, [1 => $answer . ' [' . $confidence . ']'], false, $finish);
        return $attempt;
    }

    /**
     * Every finished attempt lands in its group; previews and open attempts do not count.
     */
    public function test_groups(): void {
        global $DB;
        $this->attempt('photosynthesis', '3');
        $this->attempt('osmosis', '3');
        $this->attempt('osmosis', '2');
        $this->attempt('photosynthesis', '1');
        $this->attempt('osmosis', '1');
        $this->attempt('osmosis', '3', false);
        $preview = $this->attempt('osmosis', '3');
        $DB->set_field('quiz_attempts', 'preview', 1, ['id' => $preview->id]);

        $report = calibration_report::for_quiz((int)$this->quiz->id);
        $this->assertSame(5, $report->attempts);
        $this->assertSame([
            calibration_helper::MASTERY => 1,
            calibration_helper::BLINDSPOT => 2,
            calibration_helper::HESITANT => 1,
            calibration_helper::AWARE => 1,
        ], $report->total->counts());
        $this->assertEqualsWithDelta(0.4, $report->total->mean_accuracy(), 0.0001);
        $this->assertEqualsWithDelta((1 + 1 + 0.67 + 0.33 + 0.33) / 5, $report->total->mean_probability(), 0.0001);
        $this->assertSame(calibration_stats::OVERCONFIDENT, $report->total->verdict());
        $this->assertCount(1, $report->questions);
        $this->assertSame('Plants', reset($report->questions)['name']);
        $this->assertFalse($report->truncated);
    }

    /**
     * The cached report is used until the attempts change, and can be dropped.
     */
    public function test_cache(): void {
        global $DB;
        $this->attempt('osmosis', '3');
        $first = calibration_report::for_quiz((int)$this->quiz->id);
        $this->assertSame(1, $first->total->count());

        $DB->delete_records('question_attempt_step_data');
        $this->assertSame($first->built, calibration_report::for_quiz((int)$this->quiz->id)->built);
        $this->assertSame(1, calibration_report::for_quiz((int)$this->quiz->id)->total->count());

        calibration_report::purge((int)$this->quiz->id);
        $this->assertSame(0, calibration_report::for_quiz((int)$this->quiz->id)->total->count());

        $this->attempt('photosynthesis', '3');
        $this->assertSame(1, calibration_report::for_quiz((int)$this->quiz->id)->total->counts()[calibration_helper::MASTERY]);
    }

    /**
     * With separate groups, teachers get the numbers of their own group only.
     */
    public function test_separate_groups(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $this->quiz->cmid]);
        rebuild_course_cache((int)$this->course->id, true);
        $first = $generator->create_group(['courseid' => $this->course->id]);
        $second = $generator->create_group(['courseid' => $this->course->id]);
        $right = $this->attempt('photosynthesis', '3');
        $wrong = $this->attempt('osmosis', '3');
        $unsure = $this->attempt('osmosis', '1');
        groups_add_member($first->id, $right->userid);
        groups_add_member($second->id, $wrong->userid);
        groups_add_member($second->id, $unsure->userid);
        $teacher = $generator->create_and_enrol($this->course, 'teacher');
        groups_add_member($first->id, $teacher->id);
        $outsider = $generator->create_and_enrol($this->course, 'teacher');
        $manager = $generator->create_and_enrol($this->course, 'editingteacher');
        $quizid = (int)$this->quiz->id;
        $visible = fn(): ?int => calibration_report::visible_group(
            get_fast_modinfo($this->course->id)->get_cm((int)$this->quiz->cmid)
        );

        // Everybody first, so that a shared cache entry would show.
        $this->setUser($manager);
        $this->assertSame(0, $visible());
        $this->assertSame(3, calibration_report::for_quiz($quizid)->total->count());

        $this->setUser($teacher);
        $this->assertSame((int)$first->id, $visible());
        $report = calibration_report::for_quiz($quizid, calibration_report::MAX_RESPONSES, (int)$first->id);
        $this->assertSame(1, $report->attempts);
        $this->assertSame(1, $report->total->count());
        $this->assertSame(1, $report->total->counts()[calibration_helper::MASTERY]);

        // Another member with an attempt changes the report, although nobody dropped the cache.
        groups_remove_member($first->id, $right->userid);
        groups_add_member($first->id, $wrong->userid);
        $report = calibration_report::for_quiz($quizid, calibration_report::MAX_RESPONSES, (int)$first->id);
        $this->assertSame(1, $report->total->counts()[calibration_helper::BLINDSPOT]);

        $this->setUser($outsider);
        $this->assertNull($visible());
    }

    /**
     * Reading stops at the limit.
     */
    public function test_limit(): void {
        $this->attempt('osmosis', '3');
        $this->attempt('osmosis', '3');
        $this->attempt('osmosis', '3');
        $report = calibration_report::for_quiz((int)$this->quiz->id, 2);
        $this->assertTrue($report->truncated);
        $this->assertSame(2, $report->total->count());
    }

    /**
     * Only quizzes with confidence questions are listed.
     */
    public function test_quizzes_in_course(): void {
        $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id]);
        $this->assertSame([(int)$this->quiz->id], calibration_report::quizzes_in_course((int)$this->course->id));
        $this->assertSame([], calibration_report::quizzes_in_course((int)$this->getDataGenerator()->create_course()->id));
    }

    /**
     * The view points to the question with the most confident errors.
     */
    public function test_view(): void {
        global $PAGE;
        $context = \context_module::instance((int)$this->quiz->cmid);
        $output = $PAGE->get_renderer('core');
        $empty = new calibration_view(calibration_report::for_quiz((int)$this->quiz->id), $context, '', '');
        $data = $empty->export_for_template($output);
        $this->assertFalse($data['hasresponses']);
        $this->assertSame('', $data['recommendation']);

        $this->attempt('osmosis', '3');
        $this->attempt('photosynthesis', '3');
        $view = new calibration_view(calibration_report::for_quiz((int)$this->quiz->id), $context, '', '');
        $data = $view->export_for_template($output);
        $this->assertTrue($data['hasresponses']);
        $this->assertSame('50%', $data['accuracy']);
        $this->assertSame(get_string('verdictoverconfident', 'qtype_confidence'), $data['verdict']);
        $this->assertStringContainsString('"Plants": 50%', $data['recommendation']);
        $this->assertSame('Plants', $data['questions'][0]['name']);
        $this->assertSame(1, $data['questions'][0]['blindspot']);
        $this->assertCount(4, $data['groups']);
        $html = $output->render_from_template('qtype_confidence/calibration_report', $data);
        $this->assertStringContainsString('data-qconf-group="blindspot"', $html);
    }

    /**
     * Totals survive the round trip through the cache format.
     */
    public function test_stats_round_trip(): void {
        $stats = new calibration_stats();
        $stats->add(0, 1);
        $stats->add(1, 0.33);
        $copy = calibration_stats::from_array($stats->to_array());
        $this->assertSame($stats->counts(), $copy->counts());
        $this->assertEqualsWithDelta(0.165, $copy->gap(), 0.0001);
        $this->assertSame(0.5, $copy->share(calibration_helper::BLINDSPOT));
        $this->assertSame(0.0, (new calibration_stats())->share(calibration_helper::AWARE));
        $this->assertSame(calibration_stats::OVERCONFIDENT, $copy->verdict());
    }
}
