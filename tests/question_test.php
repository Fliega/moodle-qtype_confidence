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
use qtype_confidence\evaluator\answer_evaluator;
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
 * @copyright  2026 Fliega {@link http://fliega.com}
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
     * A number that cannot be read, or in two ways, is named before it costs marks.
     */
    public function test_unreadable_numbers(): void {
        $question = helper::make('numerical');
        $message = get_string('pleaseenternumber', 'qtype_confidence', '.');
        foreach (['9,81', '1,234.5', 'nine', '1e999', ',', 'm/s^2'] as $text) {
            $response = ['answer' => $text, 'confidence' => '80'];
            $this->assertFalse($question->is_complete_response($response), $text);
            $this->assertSame($message, $question->get_validation_error($response), $text);
            // At the end of the attempt it is marked like any other answer.
            $this->assertTrue($question->is_gradable_response($response), $text);
            $this->assertEquals(question_state::$gradedwrong, $question->grade_response($response)[1], $text);
        }
        foreach (['9.81', '-3', '.5', "1\u{00A0}234.5", '981·10⁻²', '9.81 kg'] as $text) {
            $this->assertTrue($question->is_complete_response(['answer' => $text, 'confidence' => '80']), $text);
        }
        $this->assertTrue(helper::make('text')->is_complete_response(['answer' => '9,81', 'confidence' => '1']));
    }

    /**
     * Where the comma is the decimal sign, it is read as one.
     */
    public function test_decimal_comma_of_the_language(): void {
        global $CFG;
        $question = helper::make('numerical');
        $folder = $CFG->langlocalroot . '/en_local';
        check_dir_exists($folder);
        file_put_contents(
            $folder . '/langconfig.php',
            "<?php defined('MOODLE_INTERNAL') || die();\n\$string['decsep'] = ',';\n\$string['thousandssep'] = '.';\n"
        );
        try {
            get_string_manager()->reset_caches();
            foreach (['9,81' => 1.0, '9.81' => 1.0, '1.234,5' => null] as $text => $accuracy) {
                $response = ['answer' => (string)$text, 'confidence' => '80'];
                $this->assertSame($accuracy !== null, $question->is_complete_response($response), (string)$text);
                if ($accuracy !== null) {
                    $this->assertSame($accuracy, $question->evaluate($response)->accuracy, (string)$text);
                }
            }
            $this->assertStringContainsString('1234,5', $question->get_validation_error(['answer' => '1.234,5']));
            $this->assertSame(0.1, answer_evaluator::parse_number('0,1'));
            $this->assertNull(answer_evaluator::parse_number('1.234,5'));
        } finally {
            unlink($folder . '/langconfig.php');
            get_string_manager()->reset_caches();
        }
    }

    /**
     * Strange and very long answers are marked as wrong without an error.
     */
    public function test_strange_answers(): void {
        foreach (helper::SAMPLES as $which) {
            $question = helper::make($which);
            foreach ([str_repeat('9', 100000), "\0", "a\x01b", '[[', '(', "\u{1F600}", '0', '<script>', '{$a}'] as $text) {
                $response = ['answer' => $text, 'answer2' => $text, 'confidence' => '-1'];
                $fraction = $question->grade_response($response)[0];
                $this->assertGreaterThanOrEqual($question->get_min_fraction(), $fraction);
                $this->assertLessThan(1, $fraction);
                $this->assertIsString($question->summarise_response($response));
            }
        }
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
        // Only the confidence, nothing at all, and no data of this question.
        $this->assertSame('[Medium (fairly sure)]', $question->summarise_response(['confidence' => '2']));
        $this->assertSame(['answer' => '', 'answer2' => '', 'confidence' => '2'], $question->un_summarise_response(
            $question->summarise_response(['confidence' => '2'])
        ));
        $this->assertSame('', $question->summarise_response(['answer' => ' ', 'answer2' => '', 'confidence' => '']));
        $this->assertNull($question->summarise_response([]));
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
