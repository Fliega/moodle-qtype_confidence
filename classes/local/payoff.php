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
 * Payoff configuration of a question, stored as JSON in the payoffconfig field.
 *
 * The multipliers are always stored, also for presets, so a later change of a preset never changes
 * the marks of an existing question.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class payoff {
    /** @var string Classic certainty-based payoffs. */
    public const GARDNER = 'gardner';

    /** @var string Payoffs without any penalty. */
    public const GENTLE = 'gentle';

    /** @var string Payoffs with a severe penalty for confident errors. */
    public const SAFETY = 'safety';

    /** @var string Multipliers entered by the teacher. */
    public const CUSTOM = 'custom';

    /** @var string[] All presets. */
    public const PRESETS = [self::GARDNER, self::GENTLE, self::SAFETY, self::CUSTOM];

    /** @var int Largest absolute multiplier. */
    public const LIMIT = 10;

    /** @var array<string, array{right: float[], wrong: float[]}> Multipliers for low, medium and high confidence. */
    private const VALUES = [
        self::GARDNER => ['right' => [1.0, 1.5, 2.0], 'wrong' => [0.0, -0.5, -1.5]],
        self::GENTLE => ['right' => [0.7, 0.9, 1.0], 'wrong' => [0.0, 0.0, 0.0]],
        self::SAFETY => ['right' => [0.5, 0.8, 1.0], 'wrong' => [-0.1, -0.75, -2.0]],
    ];

    /**
     * Constructor.
     *
     * @param string $preset Preset name.
     * @param float[] $right Multiplier per payoff row for a right answer, lowest confidence first.
     * @param float[] $wrong Multiplier per payoff row for a wrong answer, lowest confidence first.
     * @param float $min Lowest multiplier of the quadratic rule.
     * @param float $max Highest multiplier of the quadratic rule.
     * @param bool $doubtcredit Whether the quadratic rule rewards wrong answers given with low confidence.
     * @param bool $normalise Whether the best outcome is scaled to the full mark.
     */
    public function __construct(
        /** @var string Preset name. */
        public readonly string $preset,
        /** @var float[] Multipliers for a right answer. */
        public readonly array $right,
        /** @var float[] Multipliers for a wrong answer. */
        public readonly array $wrong,
        /** @var float Lowest multiplier of the quadratic rule. */
        public readonly float $min = -1.0,
        /** @var float Highest multiplier of the quadratic rule. */
        public readonly float $max = 1.0,
        /** @var bool Whether the quadratic rule rewards wrong answers given with low confidence. */
        public readonly bool $doubtcredit = false,
        /** @var bool Whether the best outcome is scaled to the full mark. */
        public readonly bool $normalise = true,
    ) {
    }

    /**
     * Multipliers of a preset for a scale.
     *
     * With five levels, the second and fourth lie halfway between their neighbours.
     *
     * @param string $preset Preset name; unknown names and "custom" give the classic values.
     * @param int $rows Number of payoff rows, 3 or 5.
     * @return array{right: float[], wrong: float[]}
     */
    public static function preset_values(string $preset, int $rows): array {
        $values = self::VALUES[$preset] ?? self::VALUES[self::GARDNER];
        if ($rows !== 5) {
            return $values;
        }
        return array_map(
            fn(array $v): array => [$v[0], ($v[0] + $v[1]) / 2, $v[1], ($v[1] + $v[2]) / 2, $v[2]],
            $values
        );
    }

    /**
     * Builds a configuration from loosely typed values (form, import or stored JSON).
     *
     * @param array $data Values: preset, right, wrong, min, max, doubtcredit, normalise.
     * @param int $rows Number of payoff rows of the scale.
     * @return self
     */
    public static function from_array(array $data, int $rows): self {
        $preset = in_array($data['preset'] ?? null, self::PRESETS, true) ? $data['preset'] : self::GARDNER;
        $values = self::preset_values($preset, $rows);
        foreach (['right', 'wrong'] as $side) {
            foreach (array_keys($values[$side]) as $row) {
                $values[$side][$row] = self::number($data[$side][$row] ?? null, $values[$side][$row]);
            }
        }
        return new self(
            $preset,
            $values['right'],
            $values['wrong'],
            self::number($data['min'] ?? null, -1.0),
            self::number($data['max'] ?? null, 1.0),
            !empty($data['doubtcredit']),
            !empty($data['normalise'] ?? true),
        );
    }

    /**
     * Reads the stored JSON.
     *
     * @param string|null $json Stored value.
     * @param int $rows Number of payoff rows of the scale.
     * @return self
     */
    public static function from_json(?string $json, int $rows): self {
        $data = json_decode((string)$json, true);
        return self::from_array(is_array($data) ? $data : [], $rows);
    }

    /**
     * JSON for storage.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode(get_object_vars($this), JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    /**
     * Reads a multiplier within the allowed limits.
     *
     * @param mixed $raw Raw value.
     * @param float $default Value used when the raw value is not a number.
     * @return float
     */
    private static function number(mixed $raw, float $default): float {
        return is_numeric($raw) ? max(-self::LIMIT, min(self::LIMIT, (float)$raw)) : $default;
    }
}
