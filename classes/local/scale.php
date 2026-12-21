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

/**
 * Confidence scale of a question: the levels a student can choose and what each level means.
 *
 * Buttons store the 1-based level number, the slider stores a whole percentage. Both are mapped to
 * a probability (quadratic rule, calibration) and to a payoff row (payoff matrix).
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scale {
    /** @var string Three buttons: low, medium, high. */
    public const TIERS3 = 'tiers3';

    /** @var string Five buttons from pure guess to certain. */
    public const TIERS5 = 'tiers5';

    /** @var string Slider from 0 to 100 percent. */
    public const SLIDER = 'slider';

    /** @var string[] All confidence input styles. */
    public const ALL = [self::TIERS3, self::TIERS5, self::SLIDER];

    /** @var array<string, array<int, float>> Probability per level of the button styles. */
    private const PROBABILITIES = [
        self::TIERS3 => [1 => 0.33, 2 => 0.67, 3 => 1.0],
        self::TIERS5 => [1 => 0.2, 2 => 0.4, 3 => 0.6, 4 => 0.8, 5 => 1.0],
    ];

    /** @var int Percentage from which the slider counts as medium, as in certainty-based marking. */
    private const MEDIUM_FROM = 67;

    /** @var int Percentage above which the slider counts as high, as in certainty-based marking. */
    private const HIGH_ABOVE = 80;

    /** @var int Slider value used when a student gave no confidence; equals the lowest of three buttons. */
    private const SLIDER_FALLBACK = 33;

    /** @var string Confidence input style. */
    public readonly string $ui;

    /**
     * Constructor.
     *
     * @param string|null $ui Confidence input style; unknown values fall back to three buttons.
     */
    public function __construct(?string $ui) {
        $this->ui = in_array($ui, self::ALL, true) ? $ui : self::TIERS3;
    }

    /**
     * Whether students choose a percentage instead of a level.
     *
     * @return bool
     */
    public function is_slider(): bool {
        return $this->ui === self::SLIDER;
    }

    /**
     * Number of payoff rows this scale uses.
     *
     * @return int
     */
    public function count_rows(): int {
        return $this->ui === self::TIERS5 ? 5 : 3;
    }

    /**
     * Values a student can submit, from lowest to highest confidence.
     *
     * @return int[]
     */
    public function values(): array {
        return $this->is_slider() ? range(0, 100) : array_keys(self::PROBABILITIES[$this->ui]);
    }

    /**
     * Reads a submitted value.
     *
     * @param mixed $raw Submitted value.
     * @return int|null Null when nothing valid was chosen.
     */
    public function parse(mixed $raw): ?int {
        if ((!is_string($raw) && !is_int($raw)) || !preg_match('/^\d{1,3}$/D', (string)$raw)) {
            return null;
        }
        $value = (int)$raw;
        return in_array($value, $this->values(), true) ? $value : null;
    }

    /**
     * Low confidence value used when a student gave none.
     *
     * @return int
     */
    public function fallback(): int {
        return $this->is_slider() ? self::SLIDER_FALLBACK : 1;
    }

    /**
     * Highest confidence value.
     *
     * @return int
     */
    public function highest(): int {
        return $this->is_slider() ? 100 : $this->count_rows();
    }

    /**
     * Probability a value stands for.
     *
     * @param int $value Submitted value.
     * @return float Between 0 and 1.
     */
    public function probability(int $value): float {
        return $this->is_slider() ? $value / 100 : self::PROBABILITIES[$this->ui][$value];
    }

    /**
     * Payoff row a value belongs to.
     *
     * @param int $value Submitted value.
     * @return int 1-based row.
     */
    public function row(int $value): int {
        if (!$this->is_slider()) {
            return $value;
        }
        if ($value > self::HIGH_ABOVE) {
            return 3;
        }
        return $value >= self::MEDIUM_FROM ? 2 : 1;
    }

    /**
     * Name of a value, for example "Medium (fairly sure)" or "70%".
     *
     * @param int $value Submitted value.
     * @return string
     */
    public function label(int $value): string {
        if ($this->is_slider()) {
            return get_string('percents', 'core', $value);
        }
        return get_string($this->ui . 'level' . $value, 'qtype_confidence');
    }
}
