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

namespace qtype_confidence\backup;

use mod_quiz\question\bank\qbank_helper;
use mod_quiz\quiz_settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_qtype_confidence_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_qtype_confidence_plugin::class)]
/**
 * Tests for backup and restore of confidence questions inside a quiz.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_qtype_confidence_plugin
 * @covers     \restore_qtype_confidence_plugin
 */
final class restore_test extends \advanced_testcase {
    /** @var \stdClass Course with the original quiz. */
    private \stdClass $course;

    /** @var \stdClass Original quiz. */
    private \stdClass $quiz;

    /** @var string Link to the quiz, placed in an answer feedback. */
    private string $link;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        // Restores read the extracted backup directory directly.
        $CFG->keeptempdirectoriesonbackup = true;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $this->course = $this->getDataGenerator()->create_course();
        $this->quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id, 'sumgrades' => 4]);
        $this->link = $CFG->wwwroot . '/mod/quiz/view.php?id=' . $this->quiz->cmid;
    }

    /**
     * Create the four samples, add them to the quiz and give the first answer a link and a file in its feedback.
     *
     * @param \core\context $context Context of the question category.
     * @return int[] Question ids in sample order.
     */
    private function create_questions(\core\context $context): array {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category(['contextid' => $context->id]);
        $ids = [];
        foreach (\qtype_confidence_test_helper::SAMPLES as $which) {
            $question = $generator->create_question('confidence', $which, ['category' => $category->id]);
            $ids[] = (int)$question->id;
            quiz_add_quiz_question($question->id, $this->quiz);
        }
        $answer = $DB->get_records('qtype_confidence_answers', ['questionid' => $ids[0]], 'sortorder', '*', 0, 1);
        $answer = reset($answer);
        $feedback = 'See <a href="' . $this->link . '">the quiz</a> <img src="@@PLUGINFILE@@/leaf.png" alt="leaf">';
        $DB->set_field('qtype_confidence_answers', 'feedback', $feedback, ['id' => $answer->id]);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'qtype_confidence',
            'filearea' => 'answerfeedback',
            'itemid' => $answer->id,
            'filepath' => '/',
            'filename' => 'leaf.png',
        ], 'leaf');
        return $ids;
    }

    /**
     * Context for questions shared between quizzes: a question bank activity, or the course before Moodle 5.0.
     *
     * @return \core\context
     */
    private function shared_context(): \core\context {
        if (\core_component::get_component_directory('mod_qbank') === null) {
            return \core\context\course::instance((int)$this->course->id);
        }
        $bank = $this->getDataGenerator()->create_module('qbank', ['course' => $this->course->id]);
        return \core\context\module::instance((int)$bank->cmid);
    }

    /**
     * Back up the quiz with user data.
     *
     * @return string Backup id, also the name of the extracted directory.
     */
    private function backup_quiz(): string {
        global $USER;
        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $this->quiz->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        return $backupid;
    }

    /**
     * Restore a backup into a course.
     *
     * @param string $backupid Backup id.
     * @param int $courseid Course id.
     * @return \cm_info The restored quiz.
     */
    private function restore_quiz(string $backupid, int $courseid): \cm_info {
        global $USER;
        $before = get_fast_modinfo($courseid)->get_instances_of('quiz');
        $rc = new \restore_controller(
            $backupid,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        $new = array_diff_key(get_fast_modinfo($courseid)->get_instances_of('quiz'), $before);
        $this->assertCount(1, $new);
        return reset($new);
    }

    /**
     * Question ids of a quiz in slot order.
     *
     * @param \cm_info $cm Quiz.
     * @return int[]
     */
    private function question_ids(\cm_info $cm): array {
        $slots = qbank_helper::get_question_structure((int)$cm->instance, $cm->context);
        return array_values(array_map(fn($slot) => (int)$slot->questionid, $slots));
    }

    /**
     * Stored data of a question without ids, with links to the quiz replaced by a marker.
     *
     * @param int $questionid Question id.
     * @param string $link Link expected in the texts.
     * @return array
     */
    private function snapshot(int $questionid, string $link): array {
        global $DB;
        $options = $DB->get_record('qtype_confidence_options', ['questionid' => $questionid], '*', MUST_EXIST);
        unset($options->id, $options->questionid);
        $data = ['options' => (array)$options, 'answers' => [], 'files' => [], 'hints' => []];
        $contextid = (int)$DB->get_field_sql('SELECT qc.contextid
                                                FROM {question_categories} qc
                                                JOIN {question_bank_entries} qbe ON qbe.questioncategoryid = qc.id
                                                JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                                               WHERE qv.questionid = ?', [$questionid]);
        foreach ($DB->get_records('qtype_confidence_answers', ['questionid' => $questionid], 'sortorder') as $answer) {
            $files = get_file_storage()->get_area_files(
                $contextid,
                'qtype_confidence',
                'answerfeedback',
                $answer->id,
                'filename',
                false
            );
            foreach ($files as $file) {
                $data['files'][] = $answer->sortorder . ':' . $file->get_filename() . ':' . $file->get_contenthash();
            }
            unset($answer->id, $answer->questionid);
            $data['answers'][] = str_replace($link, 'LINK', (array)$answer);
        }
        foreach ($DB->get_records('question_hints', ['questionid' => $questionid], 'id', 'id, hint, hintformat') as $hint) {
            unset($hint->id);
            $data['hints'][] = (array)$hint;
        }
        return $data;
    }

    /**
     * Options, answers, feedback files and hints survive a restore into another course.
     */
    public function test_restore_into_other_course(): void {
        $ids = $this->create_questions(\core\context\module::instance((int)$this->quiz->cmid));
        $target = $this->getDataGenerator()->create_course();
        $cm = $this->restore_quiz($this->backup_quiz(), (int)$target->id);
        $link = str_replace('id=' . $this->quiz->cmid, 'id=' . $cm->id, $this->link);
        $newids = $this->question_ids($cm);

        $this->assertCount(4, $newids);
        $this->assertEmpty(array_intersect($ids, $newids));
        foreach ($ids as $i => $id) {
            $this->assertEquals($this->snapshot($id, $this->link), $this->snapshot($newids[$i], $link));
        }
        $first = $this->snapshot($newids[0], $link);
        $this->assertCount(1, $first['files']);
        $this->assertStringContainsString('<a href="LINK">', $first['answers'][0]['feedback']);
        $this->assertCount(2, $first['hints']);
        $last = $this->snapshot($newids[3], $link);
        $this->assertSame([1, 2, 2], array_map('intval', array_column($last['answers'], 'blankno')));
        $this->assertSame('Diagnosis', $last['options']['blanklabel1']);

        // The restored questions load and grade like the originals.
        $response = ['answer' => '981 cm/s^2', 'confidence' => '90'];
        $original = \question_bank::load_question($ids[1])->grade_response($response);
        $this->assertGreaterThan(0.9, $original[0]);
        $this->assertEquals($original, \question_bank::load_question($newids[1])->grade_response($response));
    }

    /**
     * Shared questions already on the site are reused and nothing is copied.
     */
    public function test_restore_reuses_shared_questions(): void {
        global $DB;
        $ids = $this->create_questions($this->shared_context());
        $tables = ['question', 'qtype_confidence_options', 'qtype_confidence_answers', 'question_hints'];
        $count = fn() => array_map(fn($table) => $DB->count_records($table), $tables)
            + ['files' => $DB->count_records('files', ['component' => 'qtype_confidence'])];
        $before = $count();

        $cm = $this->restore_quiz($this->backup_quiz(), (int)$this->course->id);
        $this->assertSame($ids, $this->question_ids($cm));
        $this->assertSame($before, $count());
    }

    /**
     * A shared question whose answers changed since the backup is restored as a separate question.
     */
    public function test_restore_changed_question(): void {
        global $DB;
        $ids = $this->create_questions($this->shared_context());
        $backupid = $this->backup_quiz();
        $answer = fn(int $questionid) => $DB->get_record_select(
            'qtype_confidence_answers',
            'questionid = ? AND ' . $DB->sql_compare_text('answer') . ' = ' . $DB->sql_compare_text('?'),
            [$questionid, 'photo*'],
            '*',
            MUST_EXIST
        );
        $DB->set_field('qtype_confidence_answers', 'fraction', 0.25, ['id' => $answer($ids[0])->id]);
        $lastid = (int)$DB->get_field('question', 'MAX(id)', []);

        // Which of the two questions the new quiz shows depends on the Moodle version, so look at what was created.
        $this->restore_quiz($backupid, (int)$this->course->id);
        $created = array_keys($DB->get_records_select('question', 'id > ?', [$lastid]));
        $this->assertCount(1, $created);
        $this->assertEqualsWithDelta(0.5, (float)$answer((int)$created[0])->fraction, 0.0001);
        $this->assertEqualsWithDelta(0.25, (float)$answer($ids[0])->fraction, 0.0001);
    }

    /**
     * A question whose options record is missing gets the defaults when it is restored.
     */
    public function test_restore_without_options(): void {
        global $DB;
        $ids = $this->create_questions(\core\context\module::instance((int)$this->quiz->cmid));
        $DB->delete_records('qtype_confidence_options', ['questionid' => $ids[0]]);
        $backupid = $this->backup_quiz();

        $target = $this->getDataGenerator()->create_course();
        $newid = $this->question_ids($this->restore_quiz($backupid, (int)$target->id))[0];
        $options = $DB->get_record('qtype_confidence_options', ['questionid' => $newid], '*', MUST_EXIST);
        $this->assertSame('text', $options->answermode);
        $this->assertSame('tiers3', $options->confidenceui);
        $this->assertCount(3, $DB->get_records('qtype_confidence_answers', ['questionid' => $newid]));
    }

    /**
     * Restored attempts keep their responses and grade the same.
     */
    public function test_restore_attempt(): void {
        $this->create_questions(\core\context\module::instance((int)$this->quiz->cmid));
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $quizobj = quiz_settings::create((int)$this->quiz->id, (int)$student->id);
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
        $quba->set_preferred_behaviour('deferredfeedback');
        $now = time();
        $attempt = quiz_create_attempt($quizobj, 1, false, $now, false, $student->id);
        quiz_start_new_attempt($quizobj, $quba, $attempt, 1, $now);
        quiz_attempt_save_started($quizobj, $quba, $attempt);
        $responses = [
            1 => ['answer' => 'photosynthesis', 'confidence' => '2'],
            4 => ['answer' => 'pneumonia', 'answer2' => 'rest', 'confidence' => '3'],
        ];
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        foreach ($responses as $slot => $response) {
            $quba->process_action($slot, $response, $now);
        }
        $quba->finish_all_questions($now);
        \question_engine::save_questions_usage_by_activity($quba);
        $fractions = array_map(fn($slot) => $quba->get_question_fraction($slot), array_keys($responses));

        $target = $this->getDataGenerator()->create_course();
        $cm = $this->restore_quiz($this->backup_quiz(), (int)$target->id);
        $attempts = quiz_get_user_attempts((int)$cm->instance, $student->id, 'all', true);
        $this->assertCount(1, $attempts);
        $restored = \question_engine::load_questions_usage_by_activity(reset($attempts)->uniqueid);
        $this->assertSame($this->question_ids($cm)[0], (int)$restored->get_question(1, false)->id);
        foreach (array_keys($responses) as $i => $slot) {
            $data = $restored->get_question_attempt($slot)->get_last_qt_data();
            $this->assertEquals($responses[$slot], $data);
            $restored->regrade_question($slot);
            $this->assertEqualsWithDelta($fractions[$i], $restored->get_question_fraction($slot), 0.0001);
        }
    }

    /**
     * Unusable values in an edited backup are replaced like form data.
     */
    public function test_restore_edited_backup(): void {
        global $DB;
        $this->create_questions(\core\context\module::instance((int)$this->quiz->cmid));
        $backupid = $this->backup_quiz();
        $file = make_backup_temp_directory($backupid) . '/questions.xml';
        $xml = file_get_contents($file);
        $changes = [
            '~<answermode>text</answermode>~' => '<answermode>unknown</answermode>',
            '~<gradingmethod>matrix</gradingmethod>~' => '<gradingmethod>lottery</gradingmethod>',
            '~<fraction>1\.0*</fraction>~' => '<fraction>7</fraction>',
            '~<blankno>1</blankno>~' => '<blankno>9</blankno>',
        ];
        foreach ($changes as $pattern => $replacement) {
            $xml = preg_replace($pattern, $replacement, $xml, 1, $count);
            $this->assertSame(1, $count, $pattern);
        }
        file_put_contents($file, $xml);

        $target = $this->getDataGenerator()->create_course();
        $id = $this->question_ids($this->restore_quiz($backupid, (int)$target->id))[0];
        $options = $DB->get_record('qtype_confidence_options', ['questionid' => $id], '*', MUST_EXIST);
        $this->assertSame('text', $options->answermode);
        $this->assertSame('matrix', $options->gradingmethod);
        $answers = array_values($DB->get_records('qtype_confidence_answers', ['questionid' => $id], 'sortorder'));
        $this->assertEqualsWithDelta(1.0, (float)$answers[0]->fraction, 0.0001);
        $this->assertEquals(1, $answers[0]->blankno);
    }
}
