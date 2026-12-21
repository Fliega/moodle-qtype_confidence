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
use question_bank;
use question_state;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');

#[CoversClass(\qtype_confidence_question::class)]
/**
 * Tests for the question definition.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence_question
 */
final class question_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * The mark depends on confidence, the state only on the answer.
     */
    public function test_grade_response(): void {
        $question = helper::make('text');
        $grade = fn(string $answer, ?string $confidence): array =>
            $question->grade_response(array_filter(['answer' => $answer, 'confidence' => $confidence], 'is_string'));
        $this->assertEquals([1.0, question_state::$gradedright], $grade('Photosynthesis', '3'));
        $this->assertEquals([0.5, question_state::$gradedright], $grade('Photosynthesis', '1'));
        $this->assertEquals([0.375, question_state::$gradedpartial], $grade('Photo', '2'));
        $this->assertEquals([-0.75, question_state::$gradedwrong], $grade('Osmosis', '3'));
        // Missing or invalid confidence counts as low.
        $this->assertEquals([0.5, question_state::$gradedright], $grade('Photosynthesis', null));
        $this->assertEquals([0.5, question_state::$gradedright], $grade('Photosynthesis', '99'));
        $this->assertEqualsWithDelta(-0.75, $question->get_min_fraction(), 1e-7);
        $this->assertEqualsWithDelta(1.0, $question->get_max_fraction(), 1e-7);
    }

    /**
     * Complete and gradable responses.
     */
    public function test_completeness(): void {
        $question = helper::make('multiblank');
        $this->assertFalse($question->is_gradable_response(['confidence' => '3']));
        $this->assertTrue($question->is_gradable_response(['answer2' => '0']));
        $partial = ['answer' => 'x', 'confidence' => '3'];
        $this->assertFalse($question->is_complete_response($partial));
        $this->assertStringContainsString('both answers', $question->get_validation_error($partial));
        $unsure = ['answer' => 'x', 'answer2' => 'y'];
        $this->assertFalse($question->is_complete_response($unsure));
        $this->assertStringContainsString('how sure', $question->get_validation_error($unsure));
        $this->assertTrue($question->is_complete_response($unsure + ['confidence' => '1']));

        $relaxed = helper::make('text', ['requireconfidence' => 0]);
        $this->assertTrue($relaxed->is_complete_response(['answer' => 'x']));
        $this->assertStringContainsString('enter an answer', $relaxed->get_validation_error([]));
    }

    /**
     * Changing only the confidence is a new response.
     */
    public function test_is_same_response(): void {
        $question = helper::make('multiblank');
        $response = ['answer' => 'a', 'answer2' => 'b', 'confidence' => '1'];
        $this->assertTrue($question->is_same_response($response, $response));
        $this->assertFalse($question->is_same_response($response, ['confidence' => '2'] + $response));
        $this->assertFalse($question->is_same_response($response, ['answer2' => 'c'] + $response));
    }

    /**
     * Summaries name the answer and the confidence.
     */
    public function test_summaries(): void {
        $question = helper::make('multiblank');
        $response = ['answer' => 'flu', 'answer2' => 'rest', 'confidence' => '2'];
        $this->assertSame('Diagnosis: flu; Treatment: rest [Medium (fairly sure)]', $question->summarise_response($response));
        $this->assertNull($question->summarise_response(['confidence' => '2']));
        $this->assertSame('Diagnosis: pneumonia; Treatment: antibiotic', $question->get_right_answer_summary());
        $this->assertSame('9.81 m/s^2', helper::make('numerical')->get_right_answer_summary());
        $this->assertSame('H2O', helper::make('regex')->get_right_answer_summary());
        $this->assertNull(helper::make('regex', ['modelanswer' => ''])->get_right_answer_summary());
    }

    /**
     * The response analysis lists the matched answer and the calibration group.
     */
    public function test_classify_response(): void {
        foreach (helper::SAMPLES as $which) {
            $question = helper::make($which);
            $possible = $question->qtype->get_possible_responses(question_bank::load_question_data($question->id));
            foreach ([$question->get_correct_response(), ['answer' => 'zzz', 'confidence' => '1'], []] as $response) {
                $classified = $question->classify_response($response);
                $this->assertSame(array_keys($possible), array_keys($classified));
                foreach ($classified as $part => $class) {
                    $this->assertArrayHasKey((string)$class->responseclassid, $possible[$part]);
                }
            }
        }
        $question = helper::make('text');
        $group = fn(string $answer, string $confidence): string => $question->classify_response(
            ['answer' => $answer, 'confidence' => $confidence]
        )['calibration']->responseclassid;
        $this->assertSame('blindspot', $group('osmosis', '3'));
        $this->assertSame('hesitant', $group('photosynthesis', '1'));
    }

    /**
     * Attempts are not regraded with a version that stores responses differently.
     */
    public function test_regrade_with_other_version(): void {
        $question = helper::make('text');
        $this->assertNull($question->validate_can_regrade_with_other_version(helper::make('text', ['preset' => 'safety'])));
        $this->assertNotNull($question->validate_can_regrade_with_other_version(helper::make('multiblank')));
        $slider = helper::make('text', ['confidenceui' => 'slider']);
        $this->assertNotNull($question->validate_can_regrade_with_other_version($slider));
    }

    /**
     * Summaries turn back into responses, so generators can submit them.
     */
    public function test_un_summarise_response(): void {
        $text = helper::make('text');
        $response = ['answer' => 'photosynthesis', 'confidence' => '3'];
        $this->assertSame($response, $text->un_summarise_response($text->summarise_response($response)));
        $this->assertSame(['answer' => 'osmosis', 'confidence' => '2'], $text->un_summarise_response('osmosis [2]'));
        $this->assertSame(['answer' => 'osmosis'], $text->un_summarise_response('osmosis'));

        $multi = helper::make('multiblank');
        $response = ['answer' => 'pneumonia', 'answer2' => 'rest', 'confidence' => '1'];
        $this->assertSame($response, $multi->un_summarise_response($multi->summarise_response($response)));

        $slider = helper::make('numerical');
        $this->assertSame(['answer' => '9.81', 'confidence' => '80'], $slider->un_summarise_response('9.81 [80%]'));
    }
}
