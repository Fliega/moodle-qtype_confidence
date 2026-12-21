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

namespace qtype_confidence\local;

use qtype_confidence\evaluator\calibration_helper;

/**
 * Running totals of calibration groups, correctness and stated confidence for a set of responses.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calibration_stats {
    /** @var string Confidence clearly above correctness. */
    public const OVERCONFIDENT = 'overconfident';

    /** @var string Confidence clearly below correctness. */
    public const UNDERCONFIDENT = 'underconfident';

    /** @var string Confidence close to correctness. */
    public const CALIBRATED = 'calibrated';

    /** @var float Gap between mean confidence and mean correctness from which a set counts as over- or underconfident. */
    public const GAP_THRESHOLD = 0.15;

    /** @var array<string, int> Number of responses per calibration group. */
    private array $counts;

    /** @var float Sum of correctness. */
    private float $accuracy = 0.0;

    /** @var float Sum of stated probabilities. */
    private float $probability = 0.0;

    /**
     * Creates empty totals.
     */
    public function __construct() {
        $this->counts = array_fill_keys(calibration_helper::ALL, 0);
    }

    /**
     * Adds one response.
     *
     * @param float $accuracy Correctness from 0 to 1.
     * @param float $probability Stated probability from 0 to 1.
     */
    public function add(float $accuracy, float $probability): void {
        $this->counts[calibration_helper::classify($accuracy, $probability)]++;
        $this->accuracy += $accuracy;
        $this->probability += $probability;
    }

    /**
     * Number of responses.
     *
     * @return int
     */
    public function count(): int {
        return array_sum($this->counts);
    }

    /**
     * Number of responses per group.
     *
     * @return array<string, int>
     */
    public function counts(): array {
        return $this->counts;
    }

    /**
     * Share of responses in a group.
     *
     * @param string $group Group.
     * @return float From 0 to 1.
     */
    public function share(string $group): float {
        return $this->count() ? $this->counts[$group] / $this->count() : 0.0;
    }

    /**
     * Mean correctness.
     *
     * @return float From 0 to 1.
     */
    public function mean_accuracy(): float {
        return $this->count() ? $this->accuracy / $this->count() : 0.0;
    }

    /**
     * Mean stated probability.
     *
     * @return float From 0 to 1.
     */
    public function mean_probability(): float {
        return $this->count() ? $this->probability / $this->count() : 0.0;
    }

    /**
     * Mean confidence minus mean correctness; positive values mean overconfidence.
     *
     * @return float From -1 to 1.
     */
    public function gap(): float {
        return $this->mean_probability() - $this->mean_accuracy();
    }

    /**
     * Verdict from the gap.
     *
     * @return string One of the verdict constants.
     */
    public function verdict(): string {
        $gap = $this->gap();
        if ($gap >= self::GAP_THRESHOLD) {
            return self::OVERCONFIDENT;
        }
        return $gap <= -self::GAP_THRESHOLD ? self::UNDERCONFIDENT : self::CALIBRATED;
    }

    /**
     * Plain array for the cache.
     *
     * @return array
     */
    public function to_array(): array {
        return ['counts' => $this->counts, 'accuracy' => $this->accuracy, 'probability' => $this->probability];
    }

    /**
     * Restores totals from {@see to_array()}.
     *
     * @param array $data Cached data.
     * @return self
     */
    public static function from_array(array $data): self {
        $stats = new self();
        foreach (calibration_helper::ALL as $group) {
            $stats->counts[$group] = (int)($data['counts'][$group] ?? 0);
        }
        $stats->accuracy = (float)($data['accuracy'] ?? 0);
        $stats->probability = (float)($data['probability'] ?? 0);
        return $stats;
    }
}
