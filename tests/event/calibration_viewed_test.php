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

namespace qtype_confidence\event;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_confidence\local\hook_callbacks;

#[CoversClass(calibration_viewed::class)]
#[CoversClass(hook_callbacks::class)]
/**
 * Tests for the calibration event and the navigation link.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\event\calibration_viewed
 * @covers \qtype_confidence\local\hook_callbacks
 */
final class calibration_viewed_test extends \advanced_testcase {
    /**
     * The event carries the quiz and links to the report.
     */
    public function test_event(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $context = \context_module::instance((int)$quiz->cmid);
        $sink = $this->redirectEvents();
        calibration_viewed::create(['context' => $context, 'objectid' => (int)$quiz->id])->trigger();
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(calibration_viewed::class, $event);
        $this->assertEquals($course->id, $event->courseid);
        $this->assertSame('r', $event->crud);
        $this->assertStringContainsString('cmid=' . $quiz->cmid, $event->get_url()->out(false));
        $this->assertStringContainsString((string)$quiz->cmid, $event->get_description());
        $this->assertSame(['db' => 'quiz', 'restore' => 'quiz'], calibration_viewed::get_objectid_mapping());
        $this->assertFalse(calibration_viewed::get_other_mapping());
    }

    /**
     * The event belongs to a quiz.
     */
    public function test_event_needs_module(): void {
        $this->expectException(\coding_exception::class);
        calibration_viewed::create(['context' => \context_system::instance(), 'objectid' => 1]);
    }

    /**
     * Teachers of a course with confidence quizzes see the link, students do not.
     */
    public function test_navigation(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course);
        $find = function () use ($course): bool {
            global $PAGE;
            $PAGE = new \moodle_page();
            $PAGE->set_course($course);
            $PAGE->set_context(\context_course::instance($course->id));
            $PAGE->set_url('/course/view.php', ['id' => $course->id]);
            $secondary = new \core\navigation\views\secondary($PAGE);
            $secondary->initialise();
            return (bool)$secondary->find(hook_callbacks::NODE_KEY, null);
        };

        $this->setUser($teacher);
        $this->assertFalse($find());

        $this->setAdminUser();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category();
        quiz_add_quiz_question($questions->create_question('confidence', 'text', ['category' => $category->id])->id, $quiz);

        $this->setUser($teacher);
        $this->assertTrue($find());
        $this->setUser($student);
        $this->assertFalse($find());
    }
}
