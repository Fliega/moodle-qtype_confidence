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

namespace qtype_confidence\evaluator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use qtype_confidence\local\unit_config;

#[CoversClass(\qtype_confidence\evaluator\answer_evaluator::class)]
#[CoversClass(\qtype_confidence\evaluator\evaluation::class)]
#[CoversClass(\qtype_confidence\evaluator\accepted_answer::class)]
/**
 * Tests for checking answers in every mode.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\evaluator\answer_evaluator
 * @covers \qtype_confidence\evaluator\evaluation
 * @covers \qtype_confidence\evaluator\accepted_answer
 */
final class answer_evaluator_test extends \advanced_testcase {
    /**
     * Accepted answers from pairs of text and credit.
     *
     * @param array $rows Rows of answer, credit and optional input number.
     * @return accepted_answer[]
     */
    private static function answers(array $rows): array {
        return array_map(fn(array $row) => new accepted_answer(1, $row[2] ?? 1, $row[0], $row[1]), $rows);
    }

    /**
     * Cases for text and patterns.
     *
     * @return array
     */
    public static function text_provider(): array {
        return [
            'text ignores case' => ['text', 'Paris', false, 'paris', 1.0],
            'text with case' => ['text', 'Paris', true, 'paris', 0.0],
            'wildcard' => ['text', 'photo*sis', false, 'Photosynthesis', 1.0],
            'escaped asterisk' => ['text', '2\*3', false, '2*3', 1.0],
            'escaped asterisk is no wildcard' => ['text', '2\*3', false, '2xx3', 0.0],
            'text has no pattern characters' => ['text', 'a.c', false, 'abc', 0.0],
            'empty text never matches' => ['text', '*', false, ' ', 0.0],
            'pattern' => ['regex', 'H\d+O', true, 'H2O', 1.0],
            'pattern covers the whole answer' => ['regex', 'H\d+O', true, 'xH2O', 0.0],
            'pattern with alternatives stays anchored' => ['regex', 'cat|dog', true, 'catfish', 0.0],
            'pattern with slash and tilde' => ['regex', 'a/b~c', true, 'a/b~c', 1.0],
            'pattern ignores case' => ['regex', 'h2o', false, 'H2O', 1.0],
            'pattern with umlauts' => ['regex', '.{4}', true, 'Müsl', 1.0],
            'broken pattern matches nothing' => ['regex', '(', true, '(', 0.0],
            'pattern cannot break out of the anchors' => ['regex', 'cat)|(.*', true, 'dog', 0.0],
        ];
    }

    /**
     * Text and pattern matching.
     *
     * @dataProvider text_provider
     * @param string $mode Answer mode.
     * @param string $answer Accepted answer.
     * @param bool $usecase Whether case matters.
     * @param string $response Response.
     * @param float $expected Expected correctness.
     */
    #[DataProvider('text_provider')]
    public function test_text_and_pattern(string $mode, string $answer, bool $usecase, string $response, float $expected): void {
        $evaluator = new answer_evaluator($mode, self::answers([[$answer, 1.0]]), $usecase, 0.0, new unit_config());
        $this->assertSame($expected, $evaluator->evaluate([1 => $response])->accuracy);
    }

    /**
     * Patterns that would run very long are stopped and do not match.
     */
    public function test_expensive_pattern_ends(): void {
        $evaluator = new answer_evaluator('regex', self::answers([['(a+)+$', 1.0]]), true, 0.0, new unit_config());
        $this->assertSame(0.0, $evaluator->evaluate([1 => str_repeat('a', 4000) . '!'])->accuracy);
    }

    /**
     * Cases for numbers.
     *
     * @return array
     */
    public static function number_provider(): array {
        return [
            'exact' => ['none', '9.81', 1.0],
            'upper edge of tolerance' => ['none', '9.82', 1.0],
            'lower edge of tolerance' => ['none', '9.80', 1.0],
            'outside tolerance' => ['none', '9.8201', 0.0],
            'decimal comma' => ['none', '9,81', 0.0],
            'exponent' => ['none', '0.981 x 10^1', 1.0],
            'exponent with superscript' => ['none', '981·10⁻²', 1.0],
            'not a number' => ['none', 'nine', 0.0],
            'infinite' => ['none', '1e999', 0.0],
            'unit without unit mode' => ['none', '9.81 m/s^2', 0.0],
            'base unit' => ['optional', '9.81 m/s^2', 1.0],
            'no unit when optional' => ['optional', '9.81', 1.0],
            'superscript unit' => ['optional', '9.81 m / s²', 1.0],
            'converted unit' => ['optional', '981cm/s^2', 1.0],
            'unknown unit' => ['optional', '9.81 kg', 0.0],
            'required unit' => ['required', '9.81 m/s^2', 1.0],
            'missing unit when required' => ['required', '9.81', 0.0],
        ];
    }

    /**
     * Number matching with tolerance and units.
     *
     * @dataProvider number_provider
     * @param string $unitmode Unit mode.
     * @param string $response Response.
     * @param float $expected Expected correctness.
     */
    #[DataProvider('number_provider')]
    public function test_number(string $unitmode, string $response, float $expected): void {
        $units = new unit_config($unitmode, ['m/s²' => 1.0, 'cm/s^2' => 100.0]);
        $evaluator = new answer_evaluator('numerical', self::answers([['9.81', 1.0]]), false, 0.01, $units);
        $this->assertSame($expected, $evaluator->evaluate([1 => $response])->accuracy);
    }

    /**
     * The first matching answer counts, and two inputs are averaged.
     */
    public function test_order_and_two_inputs(): void {
        $answers = self::answers([['pneumonia', 1.0], ['rest', 0.5, 2], ['*', 0.2, 2]]);
        $evaluator = new answer_evaluator('multiblank', $answers, false, 0.0, new unit_config());
        $evaluation = $evaluator->evaluate([1 => 'Pneumonia', 2 => 'rest']);
        $this->assertSame(0.75, $evaluation->accuracy);
        $this->assertSame(0.5, $evaluation->fraction(2));
        $this->assertSame(0.1, $evaluator->evaluate([1 => 'rest', 2 => 'pneumonia'])->accuracy);
    }

    /**
     * Checks used by the editing form.
     */
    public function test_form_checks(): void {
        $this->assertTrue(answer_evaluator::is_valid_pattern('a{2}'));
        $this->assertTrue(answer_evaluator::is_valid_pattern('*'));
        $this->assertFalse(answer_evaluator::is_valid_pattern('a)('));
        $this->assertFalse(answer_evaluator::is_valid_pattern('a)|(b'));
        $this->assertSame(-1250.5, answer_evaluator::parse_number(' -1,250.5 '));
        $this->assertSame(1234567.0, answer_evaluator::parse_number('1,234,567'));
        // A decimal comma would become 1 or 981 without a word.
        foreach (['0,1', '9,81', '1,23', '1,2345', ','] as $text) {
            $this->assertNull(answer_evaluator::parse_number($text), $text);
        }
        $this->assertNull(answer_evaluator::parse_number('5 kg'));
        $this->assertNull(answer_evaluator::parse_number(''));
    }
}
