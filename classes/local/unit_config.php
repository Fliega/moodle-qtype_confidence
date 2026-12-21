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
 * Units accepted by a numerical question, stored as JSON in the unitconfig field.
 *
 * Multipliers follow the numerical question type of Moodle: they say how many of the unit make one
 * base unit, for example 0.001 for kW when the answer is given in W.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class unit_config {
    /** @var string Plain numbers only. */
    public const NONE = 'none';

    /** @var string A unit may be given. */
    public const OPTIONAL = 'optional';

    /** @var string A unit must be given. */
    public const REQUIRED = 'required';

    /** @var string[] All unit modes. */
    public const MODES = [self::NONE, self::OPTIONAL, self::REQUIRED];

    /** @var array<string, string> Characters written in more than one way. */
    private const VARIANTS = [
        "\u{00B2}" => '^2',
        "\u{00B3}" => '^3',
        "\u{207B}\u{00B9}" => '^-1',
        "\u{207B}\u{00B2}" => '^-2',
        "\u{207B}\u{00B3}" => '^-3',
        "\u{2212}" => '-',
        "\u{00B7}" => '*',
        "\u{22C5}" => '*',
        "\u{03BC}" => "\u{00B5}",
        "\u{2126}" => "\u{03A9}",
    ];

    /**
     * Constructor.
     *
     * @param string $mode Unit mode.
     * @param array $units Multiplier per unit, as written by the teacher.
     */
    public function __construct(
        /** @var string Unit mode. */
        public readonly string $mode = self::NONE,
        /** @var array<string, float> Multiplier per unit. */
        public readonly array $units = [],
    ) {
    }

    /**
     * Reads the units entered by a teacher, one per line as "unit = multiplier".
     *
     * @param string $text Text area content. The multiplier may be left out and is then 1.
     * @return array<string, float>|null Multiplier per unit, null when a line is not valid.
     */
    public static function parse_text(string $text): ?array {
        $units = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            [$unit, $multiplier] = array_map('trim', explode('=', $line, 2)) + [1 => '1'];
            $multiplier = str_replace(',', '.', $multiplier);
            if (!self::is_valid($unit, $multiplier)) {
                return null;
            }
            $units[$unit] = (float)$multiplier;
        }
        return $units;
    }

    /**
     * Units as text for the editing form.
     *
     * @return string
     */
    public function to_text(): string {
        $lines = [];
        foreach ($this->units as $unit => $multiplier) {
            $lines[] = $unit . ' = ' . $multiplier;
        }
        return implode("\n", $lines);
    }

    /**
     * Reads the stored JSON.
     *
     * @param string|null $json Stored value.
     * @return self
     */
    public static function from_json(?string $json): self {
        $data = json_decode((string)$json, true);
        $units = [];
        foreach ($data['units'] ?? [] as $row) {
            [$unit, $multiplier] = array_values((array)$row) + ['', 1];
            if (self::is_valid((string)$unit, (string)$multiplier)) {
                $units[(string)$unit] = (float)$multiplier;
            }
        }
        $mode = in_array($data['mode'] ?? null, self::MODES, true) ? $data['mode'] : self::NONE;
        return new self($mode, $units);
    }

    /**
     * JSON for storage.
     *
     * @return string
     */
    public function to_json(): string {
        $rows = [];
        foreach ($this->units as $unit => $multiplier) {
            $rows[] = [(string)$unit, $multiplier];
        }
        return json_encode(['mode' => $this->mode, 'units' => $rows], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Multipliers keyed by the comparable form of each unit.
     *
     * @return array<string, float>
     */
    public function comparable_units(): array {
        $units = [];
        foreach ($this->units as $unit => $multiplier) {
            $units[self::comparable((string)$unit)] = $multiplier;
        }
        return $units;
    }

    /**
     * Brings different ways of writing a unit or number into one form, for example "m / s²" and "m/s^2".
     *
     * @param string $text Text.
     * @return string
     */
    public static function comparable(string $text): string {
        return strtr(preg_replace('/\s+/u', '', $text) ?? $text, self::VARIANTS);
    }

    /**
     * Whether a unit and its multiplier can be used.
     *
     * @param string $unit Unit.
     * @param string $multiplier Multiplier.
     * @return bool
     */
    private static function is_valid(string $unit, string $multiplier): bool {
        return $unit !== '' && !preg_match('/^[\d.,+-]/', $unit) && is_numeric($multiplier)
            && is_finite((float)$multiplier) && (float)$multiplier > 0;
    }
}
