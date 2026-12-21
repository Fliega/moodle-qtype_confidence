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
 * Confidence selector shown with the answer.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_confidence\output;

use question_attempt;
use question_display_options;
use renderable;
use renderer_base;
use templatable;

/**
 * Confidence levels or percentage, with the marks at stake for each choice.
 *
 * The marks are worked out here with the question's own scorer, so the browser never repeats the grading rules.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class confidence_selector implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param question_attempt $qa Question attempt.
     * @param question_display_options $options Display options.
     */
    public function __construct(
        /** @var question_attempt Question attempt. */
        private readonly question_attempt $qa,
        /** @var question_display_options Display options. */
        private readonly question_display_options $options,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        /** @var \qtype_confidence_question $question */
        $question = $this->qa->get_question();
        $scale = $question->scale;
        $name = $this->qa->get_qt_field_name('confidence');
        $current = $scale->parse($this->qa->get_last_qt_var('confidence'));
        $outcomes = $this->outcomes();
        $template = get_string('riskpill', 'qtype_confidence', (object)['right' => '{right}', 'wrong' => '{wrong}']);
        $none = $question->requireconfidence
            ? get_string('riskpillrequired', 'qtype_confidence')
            : get_string('riskpillfallback', 'qtype_confidence', $scale->label($scale->fallback()));
        $legend = $scale->is_slider() ? 'confidencepercent' : 'confidencequestion';
        $context = [
            'id' => $name . '_qconf',
            'name' => $name,
            'legend' => $this->options->add_question_identifier_to_label(get_string($legend, 'qtype_confidence'), true),
            'readonly' => (bool)$this->options->readonly,
            'slider' => $scale->is_slider(),
            'outcomes' => json_encode($outcomes, JSON_THROW_ON_ERROR),
            'pilltemplate' => $template,
            'none' => $none,
            'pill' => $current === null ? $none : self::fill($template, $outcomes[$current]),
        ];
        if ($scale->is_slider()) {
            $context['value'] = $current ?? '';
            $context['rangevalue'] = $current ?? $scale->fallback();
            $context['sliderlabel'] = get_string('confidenceslider', 'qtype_confidence');
            return $context;
        }
        $context['hint'] = get_string('confidencehotkeys', 'qtype_confidence', $scale->highest());
        $context['levels'] = [];
        foreach ($scale->values() as $value) {
            $context['levels'][] = [
                'value' => $value,
                'id' => $name . $value,
                'label' => $scale->label($value),
                'checked' => $value === $current,
            ];
        }
        return $context;
    }

    /**
     * Marks for a right and a wrong answer at every confidence value, ready to show.
     *
     * Marks are shown when the student may see them, otherwise percentages of the mark.
     *
     * @return array<int, string[]> Right and wrong outcome keyed by confidence value.
     */
    public function outcomes(): array {
        /** @var \qtype_confidence_question $question */
        $question = $this->qa->get_question();
        $maxmark = (float)$this->qa->get_max_mark();
        $marks = $this->options->marks >= question_display_options::MARK_AND_MAX && $maxmark > 0;
        $decimals = (int)$this->options->markdp;
        $outcomes = [];
        foreach ($question->scale->values() as $value) {
            $outcomes[$value] = [];
            foreach ([1.0, 0.0] as $accuracy) {
                $fraction = $question->scorer->fraction($accuracy, $value);
                $outcomes[$value][] = $marks
                    ? get_string('riskmarks', 'qtype_confidence', self::signed($fraction * $maxmark, $decimals))
                    : get_string('riskpercent', 'qtype_confidence', self::signed($fraction * 100, 0));
            }
        }
        return $outcomes;
    }

    /**
     * Puts the outcomes of one choice into the text of the risk pill.
     *
     * @param string $template Text with the placeholders {right} and {wrong}.
     * @param string[] $outcome Right and wrong outcome.
     * @return string
     */
    public static function fill(string $template, array $outcome): string {
        return strtr($template, ['{right}' => $outcome[0], '{wrong}' => $outcome[1]]);
    }

    /**
     * Number with a sign unless it is zero.
     *
     * @param float $number Number.
     * @param int $decimals Largest number of decimals.
     * @return string
     */
    public static function signed(float $number, int $decimals): string {
        $number = round($number, $decimals);
        $text = format_float(abs($number), $decimals, true, true);
        if ($number > 0) {
            return '+' . $text;
        }
        return $number < 0 ? '−' . $text : $text;
    }
}
