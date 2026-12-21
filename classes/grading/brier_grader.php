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
 * Quadratic (Brier) scoring rule: stating the true probability of being right gives the best expected mark.
 *
 * Two variants exist, and both are strictly proper before the floor is applied:
 * - With credit for honest doubt, the score 1 - (y - p)² is stretched to the range from min to max.
 *   A wrong answer given with 0% confidence then earns the maximum.
 * - Without it, a constant is taken off the score of wrong answers, so that a wrong answer never earns
 *   anything: right answers give max · (1 - (1 - p)²), wrong ones -max · p².
 *
 * Partly right answers get the matching blend of both outcomes.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class brier_grader implements grader_interface {
    /**
     * Constructor.
     *
     * @param scale $scale Confidence scale.
     * @param payoff $payoff Payoff configuration.
     */
    public function __construct(
        /** @var scale Confidence scale. */
        private readonly scale $scale,
        /** @var payoff Payoff configuration. */
        private readonly payoff $payoff,
    ) {
    }

    #[\Override]
    public function multiplier(float $accuracy, int $confidence): float {
        $p = $this->scale->probability($confidence);
        $right = 1 - (1 - $p) ** 2;
        $wrong = 1 - $p ** 2;
        if ($this->payoff->doubtcredit) {
            $score = $accuracy * $right + (1 - $accuracy) * $wrong;
            return $this->payoff->min + ($this->payoff->max - $this->payoff->min) * $score;
        }
        return $this->payoff->max * ($accuracy * $right + (1 - $accuracy) * ($wrong - 1));
    }
}
