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
 * Tests of the student and author interface.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_confidence\output;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_confidence_test_helper as helper;
use question_display_options;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');

#[CoversClass(confidence_selector::class)]
#[CoversClass(review_badge::class)]
#[CoversClass(payoff_simulator::class)]
/**
 * Tests of the confidence selector, the review badge and the payoff preview.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\output\confidence_selector
 * @covers \qtype_confidence\output\review_badge
 * @covers \qtype_confidence\output\payoff_simulator
 */
final class output_test extends \qbehaviour_walkthrough_test_base {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Context of the selector of the current attempt.
     *
     * @return array
     */
    private function selector(): array {
        $qa = $this->quba->get_question_attempt($this->slot);
        return (new confidence_selector($qa, $this->displayoptions))->export_for_template($this->core_renderer());
    }

    /**
     * Core renderer.
     *
     * @return \renderer_base
     */
    private function core_renderer(): \renderer_base {
        global $PAGE;
        return $PAGE->get_renderer('core');
    }

    /**
     * Levels show the marks at stake, and the risk pill follows the choice.
     */
    public function test_levels(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 2);
        $context = $this->selector();
        $this->assertFalse($context['slider']);
        $this->assertCount(3, $context['levels']);
        $this->assertSame(get_string('riskpillrequired', 'qtype_confidence'), $context['pill']);
        $outcomes = json_decode($context['outcomes'], true);
        $this->assertSame(['+1 marks', '0 marks'], $outcomes[1]);
        $this->assertSame(['+2 marks', '−1.5 marks'], $outcomes[3]);

        $this->render();
        $this->assertStringContainsString('data-qconf-selector', $this->currentoutput);
        $this->assertStringContainsString('data-qconf-pill', $this->currentoutput);
        $this->assertStringNotContainsString('qconf-badge', $this->currentoutput);

        $this->process_submission(['answer' => 'photosynthesis', 'confidence' => '2']);
        $context = $this->selector();
        $this->assertTrue($context['levels'][1]['checked']);
        $this->assertSame('If right: +1.5 marks | If wrong: −0.5 marks', $context['pill']);
    }

    /**
     * Without marks in view, the outcomes are percentages of the mark.
     */
    public function test_percentages_when_marks_hidden(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 2);
        $this->displayoptions->marks = question_display_options::MAX_ONLY;
        $outcomes = json_decode($this->selector()['outcomes'], true);
        $this->assertSame(['+100% of the mark', '−75% of the mark'], $outcomes[3]);
    }

    /**
     * The slider covers every percentage, and a missing choice is explained when it is optional.
     */
    public function test_slider(): void {
        $question = helper::make('numerical', ['requireconfidence' => 0]);
        $this->start_attempt_at_question($question, 'deferredfeedback', 1);
        $context = $this->selector();
        $this->assertTrue($context['slider']);
        $this->assertSame('', $context['value']);
        $this->assertSame(33, $context['rangevalue']);
        $this->assertSame(get_string('riskpillfallback', 'qtype_confidence', '33%'), $context['pill']);
        $outcomes = json_decode($context['outcomes'], true);
        $this->assertCount(101, $outcomes);
        $this->assertSame(['+0.75 marks', '−0.25 marks'], $outcomes[50]);

        $this->render();
        $this->assertStringContainsString('type="range"', $this->currentoutput);
        $this->assertStringContainsString('type="number"', $this->currentoutput);
    }

    /**
     * The review shows the calibration group, the confidence and the multiplier.
     */
    public function test_review_badge(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 2);
        $this->process_submission(['answer' => 'osmosis', 'confidence' => '3']);
        $this->finish();
        $this->displayoptions->readonly = true;
        $this->render();
        $this->assertStringContainsString('data-qconf-result="blindspot"', $this->currentoutput);
        $this->assertStringNotContainsString('data-qconf-pill>', $this->currentoutput);
        $this->assertStringContainsString('value="3" checked disabled', $this->currentoutput);

        $qa = $this->quba->get_question_attempt($this->slot);
        $context = (new review_badge($qa, $this->displayoptions))->export_for_template($this->core_renderer());
        $this->assertSame('danger', $context['tone']);
        $this->assertSame(get_string('reviewconfidence', 'qtype_confidence', 'High (certain)'), $context['confidence']);
        $this->assertSame(get_string('reviewmultiplier', 'qtype_confidence', '−0.75'), $context['multiplier']);
        $this->assertSame('−1.5 of 2 marks', $context['marks']);

        // The multiplier is the mark in another form, so it is hidden together with the marks.
        $this->displayoptions->marks = question_display_options::MAX_ONLY;
        $context = (new review_badge($qa, $this->displayoptions))->export_for_template($this->core_renderer());
        $this->assertSame('', $context['marks']);
        $this->assertSame('', $context['multiplier']);
        $this->render();
        $this->assertStringContainsString('data-qconf-result="blindspot"', $this->currentoutput);
        $this->assertStringNotContainsString('0.75', $this->currentoutput);
    }

    /**
     * The badge never names other marks than the question: after several tries, or with a mark given by hand.
     */
    public function test_review_badge_agrees_with_the_mark(): void {
        $marks = fn(): string => (new review_badge($this->quba->get_question_attempt($this->slot), $this->displayoptions))
            ->export_for_template($this->core_renderer())['marks'];
        $this->start_attempt_at_question(helper::make('text'), 'interactive', 3);
        $this->process_submission(['answer' => 'osmosis', 'confidence' => '3', '-submit' => 1]);
        $this->assertSame('', $marks());
        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission(['answer' => 'photosynthesis', 'confidence' => '3', '-submit' => 1]);
        $this->check_current_mark(2);
        $this->assertSame('', $marks());

        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 3);
        $this->process_submission(['answer' => 'osmosis', 'confidence' => '3']);
        $this->finish();
        $this->assertSame('−2.25 of 3 marks', $marks());
        $this->manual_grade('Well argued.', 3, FORMAT_HTML);
        $this->assertSame('', $marks());
    }

    /**
     * A missing choice shows up in the review as the fallback level.
     */
    public function test_review_badge_without_choice(): void {
        $this->start_attempt_at_question(helper::make('text'), 'deferredfeedback', 1);
        $this->process_submission(['answer' => 'photosynthesis']);
        $this->finish();
        $qa = $this->quba->get_question_attempt($this->slot);
        $context = (new review_badge($qa, $this->displayoptions))->export_for_template($this->core_renderer());
        $label = get_string('confidencedefaulted', 'qtype_confidence', 'Low (guessing)');
        $this->assertSame(get_string('reviewconfidence', 'qtype_confidence', $label), $context['confidence']);
        $this->assertSame('hesitant', $context['group']);
    }

    /**
     * The preview gets the presets and the confidence values the scorer uses.
     */
    public function test_simulator_config(): void {
        $config = payoff_simulator::config();
        $this->assertSame(10, $config['limit']);
        $this->assertSame([1.0, 1.5, 2.0], $config['presets']['gardner'][3]['right']);
        $this->assertCount(5, $config['presets']['safety'][5]['wrong']);
        $this->assertArrayNotHasKey('custom', $config['presets']);
        $this->assertSame([1, 1, 1, 2, 3, 3], array_column($config['scales']['slider'], 'row'));
        $this->assertSame([0.0, 1.0], [$config['scales']['slider'][0]['p'], $config['scales']['slider'][5]['p']]);
        $this->assertCount(5, $config['scales']['tiers5']);
        $this->assertSame('Low (guessing)', $config['scales']['tiers3'][0]['label']);

        $html = $this->core_renderer()->render_from_template(
            'qtype_confidence/payoff_simulator',
            (new payoff_simulator())->export_for_template($this->core_renderer())
        );
        $this->assertStringContainsString('data-qconf-simulator', $html);
        $this->assertStringContainsString('&quot;limit&quot;:10', $html);
    }

    /**
     * Numbers get a sign unless they are zero.
     */
    public function test_signed(): void {
        $this->assertSame('+1.5', confidence_selector::signed(1.5, 2));
        $this->assertSame('−0.75', confidence_selector::signed(-0.75, 2));
        $this->assertSame('0', confidence_selector::signed(-0.001, 2));
        $this->assertSame('+33', confidence_selector::signed(33.3, 0));
    }
}
