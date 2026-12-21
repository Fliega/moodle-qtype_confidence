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

use qtype_confidence\local\payoff;
use qtype_confidence\local\scale;

/**
 * Turns answer correctness and confidence into the fraction of the question mark.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scorer {
    /** @var string Payoff matrix. */
    public const MATRIX = 'matrix';

    /** @var string Quadratic scoring rule. */
    public const BRIER = 'brier';

    /** @var string[] All grading methods. */
    public const METHODS = [self::MATRIX, self::BRIER];

    /** @var string Marks stay between zero and the full mark. */
    public const FLOOR_ZERO = 'zero';

    /** @var string Negative marks reduce the marks of other questions. */
    public const FLOOR_NEGATIVE = 'negative';

    /** @var string[] All floor modes. */
    public const FLOORS = [self::FLOOR_ZERO, self::FLOOR_NEGATIVE];

    /** @var float Factor that scales the best outcome to the full mark. */
    private readonly float $factor;

    /**
     * Constructor.
     *
     * @param grader_interface $grader Scoring strategy.
     * @param scale $scale Confidence scale.
     * @param bool $normalise Whether the best outcome is scaled to the full mark.
     * @param string $floormode Floor mode.
     */
    public function __construct(
        /** @var grader_interface Scoring strategy. */
        private readonly grader_interface $grader,
        /** @var scale Confidence scale. */
        private readonly scale $scale,
        bool $normalise,
        /** @var string Floor mode. */
        private readonly string $floormode,
    ) {
        $best = $normalise ? max($this->outcomes()) : 1.0;
        $this->factor = $best > 0 ? 1 / $best : 1.0;
    }

    /**
     * Builds the scorer for the settings of a question.
     *
     * @param string $method Grading method.
     * @param scale $scale Confidence scale.
     * @param payoff $payoff Payoff configuration.
     * @param string $floormode Floor mode.
     * @return self
     */
    public static function create(string $method, scale $scale, payoff $payoff, string $floormode): self {
        $grader = $method === self::BRIER ? new brier_grader($scale, $payoff) : new matrix_grader($scale, $payoff);
        return new self($grader, $scale, $payoff->normalise, $floormode);
    }

    /**
     * Fraction of the question mark for an answer.
     *
     * @param float $accuracy Correctness of the answer, from 0 to 1.
     * @param int $confidence Valid value of the confidence scale.
     * @return float
     */
    public function fraction(float $accuracy, int $confidence): float {
        $fraction = $this->grader->multiplier($accuracy, $confidence) * $this->factor;
        if ($this->floormode !== self::FLOOR_NEGATIVE) {
            $fraction = max(0.0, min(1.0, $fraction));
        }
        return round($fraction, 7);
    }

    /**
     * Lowest fraction an answer can get, never above 0.
     *
     * @return float
     */
    public function min_fraction(): float {
        return $this->floormode === self::FLOOR_NEGATIVE ? min(0.0, round(min($this->outcomes()) * $this->factor, 7)) : 0.0;
    }

    /**
     * Highest fraction an answer can get, never below 1.
     *
     * @return float
     */
    public function max_fraction(): float {
        return $this->floormode === self::FLOOR_NEGATIVE ? max(1.0, round(max($this->outcomes()) * $this->factor, 7)) : 1.0;
    }

    /**
     * Unscaled multipliers of right and wrong answers for every confidence value.
     *
     * Partly right answers always lie between zero and these values.
     *
     * @return float[]
     */
    private function outcomes(): array {
        $outcomes = [];
        foreach ($this->scale->values() as $value) {
            $outcomes[] = $this->grader->multiplier(1.0, $value);
            $outcomes[] = $this->grader->multiplier(0.0, $value);
        }
        return $outcomes;
    }
}
