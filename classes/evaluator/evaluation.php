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

/**
 * Outcome of checking a response, before confidence is taken into account.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class evaluation {
    /** @var float Correctness of the whole response, from 0 to 1. */
    public readonly float $accuracy;

    /**
     * Constructor.
     *
     * @param array $matches Matching answer per input, null when nothing matched.
     */
    public function __construct(
        /** @var array<int, accepted_answer|null> Matching answer per input. */
        public readonly array $matches,
    ) {
        $total = 0.0;
        foreach (array_keys($matches) as $blankno) {
            $total += $this->fraction($blankno);
        }
        $this->accuracy = $matches ? round($total / count($matches), 7) : 0.0;
    }

    /**
     * Correctness of one input.
     *
     * @param int $blankno Input number.
     * @return float From 0 to 1.
     */
    public function fraction(int $blankno): float {
        return $this->matches[$blankno]?->fraction ?? 0.0;
    }
}
