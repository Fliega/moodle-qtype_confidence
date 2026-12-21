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
 * Sorts an attempt into one of four groups by comparing confidence with correctness.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calibration_helper {
    /** @var string High confidence, right answer. */
    public const MASTERY = 'mastery';

    /** @var string High confidence, wrong answer. */
    public const BLINDSPOT = 'blindspot';

    /** @var string Low confidence, right answer. */
    public const HESITANT = 'hesitant';

    /** @var string Low confidence, wrong answer. */
    public const AWARE = 'aware';

    /** @var string[] All groups. */
    public const ALL = [self::MASTERY, self::BLINDSPOT, self::HESITANT, self::AWARE];

    /** @var array<string, string> Bootstrap colour of each group. */
    public const TONES = [
        self::MASTERY => 'success',
        self::BLINDSPOT => 'danger',
        self::HESITANT => 'warning',
        self::AWARE => 'info',
    ];

    /** @var float Probability and correctness from which an attempt counts as confident and as right. */
    private const THRESHOLD = 0.5;

    /**
     * Group of an attempt.
     *
     * @param float $accuracy Correctness of the answer, from 0 to 1.
     * @param float $probability Stated probability of being right, from 0 to 1.
     * @return string One of the group constants.
     */
    public static function classify(float $accuracy, float $probability): string {
        if ($accuracy >= self::THRESHOLD) {
            return $probability >= self::THRESHOLD ? self::MASTERY : self::HESITANT;
        }
        return $probability >= self::THRESHOLD ? self::BLINDSPOT : self::AWARE;
    }

    /**
     * Whether answers of a group count as right.
     *
     * @param string $group Group.
     * @return bool
     */
    public static function is_right(string $group): bool {
        return $group === self::MASTERY || $group === self::HESITANT;
    }
}
