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

namespace qtype_confidence\grading;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use qtype_confidence\local\payoff;
use qtype_confidence\local\scale;

#[CoversClass(\qtype_confidence\grading\scorer::class)]
#[CoversClass(\qtype_confidence\grading\matrix_grader::class)]
#[CoversClass(\qtype_confidence\grading\brier_grader::class)]
#[CoversClass(\qtype_confidence\local\payoff::class)]
#[CoversClass(\qtype_confidence\local\scale::class)]
/**
 * Tests for turning correctness and confidence into marks.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence\grading\scorer
 * @covers \qtype_confidence\grading\matrix_grader
 * @covers \qtype_confidence\grading\brier_grader
 * @covers \qtype_confidence\local\payoff
 * @covers \qtype_confidence\local\scale
 */
final class scorer_test extends \basic_testcase {
    /**
     * Cases for the payoff matrix. Expected values are right and wrong per level.
     *
     * @return array
     */
    public static function matrix_provider(): array {
        return [
            'classic as entered' => ['gardner', 'tiers3', false, 'negative', [1.0, 1.5, 2.0], [0.0, -0.5, -1.5], -1.5, 2.0],
            'classic scaled' => ['gardner', 'tiers3', true, 'negative', [0.5, 0.75, 1.0], [0.0, -0.25, -0.75], -0.75, 1.0],
            'classic scaled with floor' => ['gardner', 'tiers3', true, 'zero', [0.5, 0.75, 1.0], [0.0, 0.0, 0.0], 0.0, 1.0],
            'classic as entered with floor' => ['gardner', 'tiers3', false, 'zero', [1.0, 1.0, 1.0], [0.0, 0.0, 0.0], 0.0, 1.0],
            'gentle' => ['gentle', 'tiers3', true, 'negative', [0.7, 0.9, 1.0], [0.0, 0.0, 0.0], 0.0, 1.0],
            'safety' => ['safety', 'tiers3', true, 'negative', [0.5, 0.8, 1.0], [-0.1, -0.75, -2.0], -2.0, 1.0],
            'classic with five levels' => ['gardner', 'tiers5', false, 'negative', [1.0, 1.25, 1.5, 1.75, 2.0],
                [0.0, -0.25, -0.5, -1.0, -1.5], -1.5, 2.0],
        ];
    }

    /**
     * Payoff matrix with scaling and floor.
     *
     * @dataProvider matrix_provider
     * @param string $preset Preset.
     * @param string $ui Confidence input.
     * @param bool $normalise Whether to scale.
     * @param string $floor Floor mode.
     * @param float[] $right Expected fractions of right answers.
     * @param float[] $wrong Expected fractions of wrong answers.
     * @param float $min Expected lowest fraction.
     * @param float $max Expected highest fraction.
     */
    #[DataProvider('matrix_provider')]
    public function test_matrix(
        string $preset,
        string $ui,
        bool $normalise,
        string $floor,
        array $right,
        array $wrong,
        float $min,
        float $max
    ): void {
        $scale = new scale($ui);
        $payoff = payoff::from_array(['preset' => $preset, 'normalise' => $normalise], $scale->count_rows());
        $scorer = scorer::create('matrix', $scale, $payoff, $floor);
        foreach ($scale->values() as $index => $value) {
            $this->assertEqualsWithDelta($right[$index], $scorer->fraction(1.0, $value), 1e-7);
            $this->assertEqualsWithDelta($wrong[$index], $scorer->fraction(0.0, $value), 1e-7);
            if ($normalise) {
                $this->assertEqualsWithDelta($right[$index] / 2, $scorer->fraction(0.5, $value), 1e-7);
            }
        }
        $this->assertEqualsWithDelta($min, $scorer->min_fraction(), 1e-7);
        $this->assertEqualsWithDelta($max, $scorer->max_fraction(), 1e-7);
    }

    /**
     * The slider uses the bands of certainty-based marking.
     */
    public function test_slider_bands(): void {
        $scale = new scale('slider');
        $this->assertSame([1, 1, 2, 2, 3, 3], array_map($scale->row(...), [0, 66, 67, 80, 81, 100]));
    }

    /**
     * Values outside the scale are not accepted.
     */
    public function test_parse_confidence(): void {
        $tiers = new scale('tiers3');
        $this->assertSame(3, $tiers->parse('3'));
        foreach (['0', '4', '-1', '2.5', '1e0', '', null, "3\n", ['3']] as $raw) {
            $this->assertNull($tiers->parse($raw));
        }
        $this->assertSame(0, (new scale('slider'))->parse('0'));
        $this->assertNull((new scale('slider'))->parse('101'));
        $this->assertSame('tiers3', (new scale('nonsense'))->ui);
    }

    /**
     * The quadratic rule without credit for doubt: known values.
     */
    public function test_quadratic_values(): void {
        $scale = new scale('slider');
        $scorer = scorer::create('brier', $scale, payoff::from_array([], 3), 'negative');
        $this->assertEqualsWithDelta(1.0, $scorer->fraction(1.0, 100), 1e-7);
        $this->assertEqualsWithDelta(0.75, $scorer->fraction(1.0, 50), 1e-7);
        $this->assertEqualsWithDelta(0.0, $scorer->fraction(1.0, 0), 1e-7);
        $this->assertEqualsWithDelta(0.0, $scorer->fraction(0.0, 0), 1e-7);
        $this->assertEqualsWithDelta(-0.25, $scorer->fraction(0.0, 50), 1e-7);
        $this->assertEqualsWithDelta(-1.0, $scorer->min_fraction(), 1e-7);
    }

    /**
     * With credit for doubt, the classic Brier score is stretched to the range.
     */
    public function test_quadratic_with_doubt_credit(): void {
        $scale = new scale('slider');
        $payoff = payoff::from_array(['doubtcredit' => true, 'min' => -2, 'max' => 1], 3);
        $scorer = scorer::create('brier', $scale, $payoff, 'negative');
        $this->assertEqualsWithDelta(1.0, $scorer->fraction(0.0, 0), 1e-7);
        $this->assertEqualsWithDelta(-2.0, $scorer->fraction(1.0, 0), 1e-7);
        $this->assertEqualsWithDelta(-2 + 3 * 0.75, $scorer->fraction(1.0, 50), 1e-7);
    }

    /**
     * Stating the true probability gives the best expected mark in both variants.
     */
    public function test_quadratic_rule_is_proper(): void {
        $scale = new scale('slider');
        foreach ([false, true] as $doubtcredit) {
            $payoff = payoff::from_array(['doubtcredit' => $doubtcredit], 3);
            $scorer = scorer::create('brier', $scale, $payoff, 'negative');
            foreach ([10, 35, 70, 95] as $truth) {
                $expected = [];
                foreach ($scale->values() as $value) {
                    $expected[$value] = $truth / 100 * $scorer->fraction(1.0, $value)
                        + (1 - $truth / 100) * $scorer->fraction(0.0, $value);
                }
                $this->assertSame($truth, array_search(max($expected), $expected, true));
            }
        }
    }

    /**
     * Stored payoffs survive a round trip, and damaged ones fall back to the preset.
     */
    public function test_payoff_storage(): void {
        $payoff = payoff::from_array(['preset' => 'custom', 'right' => [1, 2, 99], 'wrong' => [0, -1, -3]], 3);
        $this->assertSame([1.0, 2.0, 10.0], $payoff->right);
        $this->assertEquals($payoff, payoff::from_json($payoff->to_json(), 3));
        $this->assertSame([1.0, 1.5, 2.0], payoff::from_json('{broken', 3)->right);
    }
}
