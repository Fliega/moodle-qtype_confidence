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

namespace qtype_confidence;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_confidence_test_helper as helper;
use question_state;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');

#[CoversClass(\qtype_confidence_question::class)]
#[CoversClass(\qtype_confidence_renderer::class)]
/**
 * Walks attempts through the question engine.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence_question
 * @covers \qtype_confidence_renderer
 */
final class walkthrough_test extends \qbehaviour_walkthrough_test_base {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Every sample can be answered, submitted and reviewed.
     */
    public function test_deferred_feedback(): void {
        foreach (helper::SAMPLES as $which) {
            $question = helper::make($which);
            $this->start_attempt_at_question($question, 'deferredfeedback', 4);
            $this->render();
            $this->assertStringNotContainsString('checked', $this->currentoutput);
            $this->process_submission(['answer' => 'something']);
            $this->check_current_state(question_state::$invalid);
            $this->process_submission($question->get_correct_response());
            $this->check_current_state(question_state::$complete);
            $this->finish();
            $this->check_current_state(question_state::$gradedright);
            $this->check_current_mark(4);
            $this->render();
            $this->assertStringContainsString(s($question->get_right_answer_summary()), $this->currentoutput);
        }
    }

    /**
     * A confident error costs marks when negative marks are allowed.
     */
    public function test_negative_mark(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 2);
        $this->process_submission(['answer' => '<b>osmosis', 'confidence' => '3']);
        $this->finish();
        $this->check_current_state(question_state::$gradedwrong);
        $this->check_current_mark(-1.5);
        $this->render();
        $this->assertStringContainsString('value="&lt;b&gt;osmosis"', $this->currentoutput);
        $this->assertStringContainsString('No.', $this->currentoutput);
    }

    /**
     * An answer without confidence is still marked at the end, with low confidence.
     */
    public function test_missing_confidence(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 2);
        $this->process_submission(['answer' => 'photosynthesis']);
        $this->check_current_state(question_state::$invalid);
        $this->finish();
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(1);
    }

    /**
     * The history names every step, also a confidence without an answer and an answer that was taken back.
     */
    public function test_history(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 2);
        $this->process_submission(['answer' => '', 'confidence' => '3']);
        $this->check_current_state(question_state::$todo);
        $this->process_submission(['answer' => 'osmosis', 'confidence' => '3']);
        $this->process_submission(['answer' => '', 'confidence' => '']);
        $attempt = $this->get_question_attempt();
        $actions = array_map([$attempt, 'summarise_action'], iterator_to_array($attempt->get_step_iterator(), false));
        $this->assertSame('Saved: [High (certain)]', $actions[1]);
        $this->assertSame('Saved: osmosis [High (certain)]', $actions[2]);
        $this->assertStringNotContainsString('{$a}', implode(' ', $actions));
        $this->finish();
        $this->check_current_state(question_state::$gaveup);
    }

    /**
     * An unreadable number uses up no try, and the message says how to write it.
     */
    public function test_unreadable_number_in_interactive(): void {
        $this->start_attempt_at_question(helper::make('numerical'), 'interactive', 3);
        $this->process_submission(['answer' => '9,81', 'confidence' => '100', '-submit' => 1]);
        $this->check_current_state(question_state::$invalid);
        $this->render();
        $this->assertStringContainsString(get_string('pleaseenternumber', 'qtype_confidence', '.'), $this->currentoutput);
        $this->process_submission(['answer' => '9.81', 'confidence' => '100', '-submit' => 1]);
        $this->check_current_mark(3);
    }

    /**
     * Labels with a comparison sign stay whole, and tags never reach the page.
     */
    public function test_labels(): void {
        $question = helper::make('multiblank', [
            'blanklabel1' => 'p<0.05 & n>3', 'blanklabel2' => '<b onclick="x()">Dose</b> <3 mg',
        ]);
        $this->start_attempt_at_question($question, 'deferredfeedback', 2);
        $this->render();
        $this->assertStringContainsString('p&lt;0.05 &amp; n&gt;3', $this->currentoutput);
        $this->assertStringContainsString('Dose &lt;3 mg', $this->currentoutput);
        $this->assertStringNotContainsString('onclick', $this->currentoutput);
    }

    /**
     * Before the end, the page says nothing about the accepted answers or the group of the answer.
     */
    public function test_nothing_leaks_before_the_end(): void {
        foreach (['deferredfeedback', 'interactive'] as $behaviour) {
            $this->start_attempt_at_question(helper::make('text'), $behaviour, 2);
            $this->process_submission(['answer' => 'osmosis', 'confidence' => '3']);
            $this->displayoptions->hide_all_feedback();
            $this->render();
            foreach (['photo', 'No.', 'Well done', 'chapter', 'blindspot', 'qconf-badge'] as $text) {
                $this->assertStringNotContainsString($text, $this->currentoutput);
            }
        }
    }

    /**
     * Several tries never go below zero.
     */
    public function test_interactive(): void {
        $this->start_attempt_at_question(helper::make('text'), 'interactive', 3);
        $this->process_submission(['answer' => 'osmosis', '-submit' => 1]);
        $this->check_current_state(question_state::$invalid);
        $this->process_submission(['answer' => 'osmosis', 'confidence' => '3', '-submit' => 1]);
        $this->check_current_state(question_state::$todo);
        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission(['answer' => 'photosynthesis', 'confidence' => '3', '-submit' => 1]);
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(2);
    }

    /**
     * The review tells the student which calibration group the answer is in, unless coaching is off.
     */
    public function test_coaching(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 1);
        $this->process_submission(['answer' => 'osmosis', 'confidence' => '3']);
        $this->finish();
        $this->render();
        $this->assertStringContainsString('data-qconf-calibration="blindspot"', $this->currentoutput);
        $this->assertStringContainsString(get_string('coachblindspot', 'qtype_confidence'), $this->currentoutput);

        set_config('showcoaching', 0, 'qtype_confidence');
        $this->render();
        $this->assertStringNotContainsString('data-qconf-calibration', $this->currentoutput);
    }

    /**
     * The coaching tip would tell whether the answer is right, so it follows that review option.
     */
    public function test_coaching_needs_correctness(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 1);
        $this->process_submission(['answer' => 'osmosis', 'confidence' => '3']);
        $this->finish();
        $this->displayoptions->feedback = \question_display_options::VISIBLE;
        $this->displayoptions->correctness = \question_display_options::HIDDEN;
        $this->render();
        $this->assertStringNotContainsString('qconf-coach', $this->currentoutput);
        $this->assertStringNotContainsString('blindspot', $this->currentoutput);
        // The feedback of the author stays.
        $this->assertStringContainsString('No.', $this->currentoutput);

        $this->displayoptions->correctness = \question_display_options::VISIBLE;
        $this->render();
        $this->assertStringContainsString('qconf-coach', $this->currentoutput);
    }
}
