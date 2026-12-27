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
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');

/**
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_confidence_sample_data {
    /**
     * Form data of the questions: every answer mode, confidence input and way of scoring.
     *
     * @return stdClass[]
     */
    public function forms(): array {
        $changes = [
            ['text', 'Text: classic payoff', []],
            ['text', 'Text: gentle payoff, five levels', ['preset' => 'gentle', 'confidenceui' => 'tiers5']],
            ['text', 'Text: never below zero', ['preset' => 'safety', 'floormode' => 'zero']],
            ['text', 'Text: own multipliers, not scaled', ['preset' => 'custom', 'normalise' => 0,
                'payoffright' => ['0.5', '1', '1.25', '1.25', '1.25'], 'payoffwrong' => ['0', '-0.25', '-3', '-3', '-3']]],
            ['text', 'Text: confidence is optional', ['requireconfidence' => 0]],
            ['numerical', 'Number: quadratic rule, percentage', []],
            ['numerical', 'Number: credit for honest doubt', ['doubtcredit' => 1]],
            ['numerical', 'Number: payoff matrix with units', ['gradingmethod' => 'matrix', 'confidenceui' => 'tiers3',
                'unitmode' => 'required']],
            ['regex', 'Pattern "A & B": p<0.05', []],
            ['multiblank', 'Two answers: safety critical', []],
            ['multiblank', 'Two answers: quadratic rule', ['gradingmethod' => 'brier', 'confidenceui' => 'tiers5',
                'blanklabel1' => 'Diagnose & "Befund"', 'blanklabel2' => '治疗']],
        ];
        $forms = [];
        foreach ($changes as [$which, $name, $values]) {
            $form = qtype_confidence_test_helper::form_data($which);
            foreach (['name' => $name] + $values as $field => $value) {
                $form->$field = $value;
            }
            $forms[] = $form;
        }
        return $forms;
    }

    /**
     * Answer of one kind to a question.
     *
     * @param qtype_confidence_question $question Question of an attempt.
     * @param string $kind One of right, partly, wrong and empty.
     * @return string[]
     */
    public function answer(qtype_confidence_question $question, string $kind): array {
        $levels = $question->scale->values();
        return match ($kind) {
            'right' => $question->get_correct_response(),
            // Right, but with the lowest confidence.
            'partly' => ['confidence' => (string)$levels[0]] + $question->get_correct_response(),
            // Wrong, and sure about it.
            'wrong' => array_fill_keys($question->get_answer_fields(), 'p<0.05 & "maybe" 7')
                + ['confidence' => (string)end($levels)],
            default => [],
        };
    }
}
