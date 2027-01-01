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
 * Summary of the confidence result in the review.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_confidence\output;

use qtype_confidence\evaluator\calibration_helper;
use question_attempt;
use question_display_options;
use question_state;
use renderable;
use renderer_base;
use templatable;

/**
 * Correctness, chosen confidence and the multiplier they led to.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class review_badge implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param question_attempt $qa Question attempt with a gradable response.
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
        $response = $this->qa->get_last_qt_data();
        $accuracy = $question->evaluate($response)->accuracy;
        $label = $question->scale->label($question->get_effective_confidence($response));
        if ($question->get_chosen_confidence($response) === null) {
            $label = get_string('confidencedefaulted', 'qtype_confidence', $label);
        }
        $fraction = (float)$question->grade_response($response)[0];
        $group = $question->get_calibration($response);
        $context = [
            'group' => $group,
            'tone' => calibration_helper::TONES[$group],
            'calibration' => get_string('calibration' . $group, 'qtype_confidence'),
            'correctness' => question_state::graded_state_for_fraction($accuracy)->default_string(true),
            'confidence' => get_string('reviewconfidence', 'qtype_confidence', $label),
            'multiplier' => '',
            'marks' => '',
        ];
        $maxmark = (float)$this->qa->get_max_mark();
        if ($this->options->marks < question_display_options::MARK_AND_MAX) {
            // The multiplier is the share of the mark, so it would give away a hidden mark.
            return $context;
        }
        $context['multiplier'] = get_string('reviewmultiplier', 'qtype_confidence', confidence_selector::signed($fraction, 2));
        $mark = $this->qa->get_mark();
        // After several tries or with a mark given by hand, the question got another mark than the answer earns by itself.
        if ($maxmark > 0 && $mark !== null && abs((float)$mark - $fraction * $maxmark) < 0.00001) {
            $decimals = (int)$this->options->markdp;
            $context['marks'] = get_string('reviewmarks', 'qtype_confidence', (object)[
                'mark' => confidence_selector::signed($fraction * $maxmark, $decimals),
                'max' => format_float($maxmark, $decimals, true, true),
            ]);
        }
        return $context;
    }
}
