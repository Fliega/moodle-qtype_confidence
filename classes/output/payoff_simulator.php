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

/**
 * Live preview of the payoffs in the editing form.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_confidence\output;

use html_writer;
use qtype_confidence\local\payoff;
use qtype_confidence\local\scale;
use renderable;
use renderer_base;
use templatable;

/**
 * Table of the marks for right and wrong answers at each confidence, filled in by the browser.
 *
 * Preset values, probabilities and payoff rows come from the server, so the browser only applies
 * the formulas of the scoring strategies to the values in the form.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class payoff_simulator implements renderable, templatable {
    /** @var int[] Slider positions shown: both ends and every payoff row. */
    public const SLIDER_SAMPLES = [0, 25, 50, 75, 90, 100];

    /**
     * Settings the browser needs.
     *
     * @return array Largest multiplier, confidence values per input and preset multipliers per number of rows.
     */
    public static function config(): array {
        $scales = [];
        foreach (scale::ALL as $ui) {
            $scale = new scale($ui);
            $scales[$ui] = [];
            foreach ($scale->is_slider() ? self::SLIDER_SAMPLES : $scale->values() as $value) {
                $scales[$ui][] = [
                    'label' => $scale->label($value),
                    'p' => $scale->probability($value),
                    'row' => $scale->row($value),
                ];
            }
        }
        $presets = [];
        foreach (array_diff(payoff::PRESETS, [payoff::CUSTOM]) as $preset) {
            foreach ([3, 5] as $rows) {
                $presets[$preset][$rows] = payoff::preset_values($preset, $rows);
            }
        }
        return ['limit' => payoff::LIMIT, 'scales' => $scales, 'presets' => $presets];
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        return [
            'id' => html_writer::random_id('qconf-sim'),
            'config' => json_encode(self::config(), JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR),
        ];
    }
}
