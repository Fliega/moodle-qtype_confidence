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

/**
 * Contract of the confidence scoring strategies.
 *
 * A strategy turns answer correctness and confidence into a multiplier of the question mark. The
 * scorer then applies the scaling and floor settings, which are the same for every strategy.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface grader_interface {
    /**
     * Multiplier for an answer.
     *
     * @param float $accuracy Correctness of the answer, from 0 (wrong) to 1 (right).
     * @param int $confidence Valid value of the question's confidence scale.
     * @return float Unscaled multiplier, may be negative or above 1.
     */
    public function multiplier(float $accuracy, int $confidence): float;
}
