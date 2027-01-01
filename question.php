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
 * Question definition class of the confidence question type.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_confidence\evaluator\accepted_answer;
use qtype_confidence\evaluator\answer_evaluator;
use qtype_confidence\evaluator\calibration_helper;
use qtype_confidence\evaluator\evaluation;
use qtype_confidence\grading\scorer;
use qtype_confidence\local\scale;
use qtype_confidence\local\unit_config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/questionbase.php');

/**
 * Represents a confidence-weighted short answer question.
 *
 * Responses hold "answer", for two inputs also "answer2", and "confidence".
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_confidence_question extends question_graded_automatically {
    /** @var string Response analysis part with the calibration groups. */
    public const CALIBRATION_PART = 'calibration';

    /** @var string Answer mode, see {@see answer_evaluator}. */
    public string $answermode = answer_evaluator::TEXT;

    /** @var bool Whether a response without confidence is incomplete. */
    public bool $requireconfidence = true;

    /** @var accepted_answer[] Accepted answers in the order they are tried. */
    public array $answers = [];

    /** @var array<int, string> Labels of the two inputs, only used with two inputs. */
    public array $blanklabels = [];

    /** @var string Right answer to show for patterns and wildcards, may be empty. */
    public string $modelanswer = '';

    /** @var unit_config Accepted units. */
    public unit_config $units;

    /** @var scale Confidence scale. */
    public scale $scale;

    /** @var answer_evaluator Checks the answer. */
    public answer_evaluator $evaluator;

    /** @var scorer Turns correctness and confidence into the mark. */
    public scorer $scorer;

    /**
     * Response variable of each input.
     *
     * @return array<int, string> Variable name keyed by input number.
     */
    public function get_answer_fields(): array {
        return $this->answermode === answer_evaluator::MULTIBLANK ? [1 => 'answer', 2 => 'answer2'] : [1 => 'answer'];
    }

    #[\Override]
    public function get_expected_data() {
        return array_fill_keys($this->get_answer_fields(), PARAM_RAW_TRIMMED) + ['confidence' => PARAM_RAW_TRIMMED];
    }

    /**
     * Text of each input.
     *
     * @param array $response Response.
     * @return array<int, string>
     */
    protected function get_texts(array $response): array {
        return array_map(fn(string $field): string => trim((string)($response[$field] ?? '')), $this->get_answer_fields());
    }

    /**
     * Confidence the student chose.
     *
     * @param array $response Response.
     * @return int|null Null when the student made no valid choice.
     */
    public function get_chosen_confidence(array $response): ?int {
        return $this->scale->parse($response['confidence'] ?? null);
    }

    /**
     * Confidence used for the mark: the student's choice or a low value when there is none.
     *
     * @param array $response Response.
     * @return int
     */
    public function get_effective_confidence(array $response): int {
        return $this->get_chosen_confidence($response) ?? $this->scale->fallback();
    }

    /**
     * Checks the answer without regard to confidence.
     *
     * @param array $response Response.
     * @return evaluation
     */
    public function evaluate(array $response): evaluation {
        return $this->evaluator->evaluate($this->get_texts($response));
    }

    /**
     * Calibration group of a response.
     *
     * @param array $response Response.
     * @return string See {@see calibration_helper}.
     */
    public function get_calibration(array $response): string {
        return calibration_helper::classify(
            $this->evaluate($response)->accuracy,
            $this->scale->probability($this->get_effective_confidence($response))
        );
    }

    #[\Override]
    public function grade_response(array $response) {
        $accuracy = $this->evaluate($response)->accuracy;
        // The state tells whether the answer is right. A right answer given with doubt is still right.
        return [
            $this->scorer->fraction($accuracy, $this->get_effective_confidence($response)),
            question_state::graded_state_for_fraction($accuracy),
        ];
    }

    #[\Override]
    public function get_min_fraction() {
        return $this->scorer->min_fraction();
    }

    #[\Override]
    public function get_max_fraction() {
        return $this->scorer->max_fraction();
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return implode('', $this->get_texts($response)) !== '';
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return !in_array('', $this->get_texts($response), true)
            && $this->is_readable($response)
            && (!$this->requireconfidence || $this->get_chosen_confidence($response) !== null);
    }

    #[\Override]
    public function get_validation_error(array $response) {
        if ($this->is_complete_response($response)) {
            return '';
        }
        if (in_array('', $this->get_texts($response), true)) {
            $key = $this->answermode === answer_evaluator::MULTIBLANK ? 'pleaseenterbothanswers' : 'pleaseenterananswer';
            return get_string($key, 'qtype_confidence');
        }
        if (!$this->is_readable($response)) {
            return get_string('pleaseenternumber', 'qtype_confidence', answer_evaluator::decimal_sign());
        }
        return get_string('pleasechooseconfidence', 'qtype_confidence');
    }

    /**
     * Whether the numbers of a response can be read. Only numerical questions expect one.
     *
     * @param array $response Response.
     * @return bool
     */
    private function is_readable(array $response): bool {
        return !in_array(false, array_map($this->evaluator->is_readable(...), $this->get_texts($response)), true);
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        foreach (array_keys($this->get_expected_data()) as $field) {
            if (!question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, $field)) {
                return false;
            }
        }
        return true;
    }

    #[\Override]
    public function summarise_response(array $response) {
        if (!array_intersect_key($response, $this->get_expected_data())) {
            return null;
        }
        // An emptied answer is an empty text. With null, the history of the attempt shows "Saved: {$a}".
        $summary = $this->is_gradable_response($response) ? $this->summarise_answer($response) : '';
        $confidence = $this->get_chosen_confidence($response);
        return $confidence === null ? $summary : ltrim($summary . ' [' . $this->scale->label($confidence) . ']');
    }

    #[\Override]
    public function un_summarise_response(string $summary) {
        $confidence = null;
        if (preg_match('/^(?:(.*) )?\[([^\]]+)\]$/s', $summary, $matches)) {
            [, $summary, $confidence] = $matches;
        }
        $response = [];
        $fields = $this->get_answer_fields();
        $texts = count($fields) > 1 ? explode('; ', $summary, count($fields)) : [$summary];
        foreach ($fields as $blankno => $field) {
            $text = $texts[$blankno - 1] ?? '';
            $prefix = isset($this->blanklabels[$blankno]) ? $this->blanklabels[$blankno] . ': ' : '';
            $response[$field] = $prefix !== '' && str_starts_with($text, $prefix) ? substr($text, strlen($prefix)) : $text;
        }
        if ($confidence !== null) {
            $response['confidence'] = (string)$this->parse_confidence_label($confidence);
        }
        return $response;
    }

    /**
     * Confidence value from its label, its number or a percentage.
     *
     * @param string $label Label as shown by {@see summarise_response()}.
     * @return int|null Null when nothing matches.
     */
    protected function parse_confidence_label(string $label): ?int {
        foreach ($this->scale->values() as $value) {
            if ($this->scale->label($value) === $label) {
                return $value;
            }
        }
        return $this->scale->parse(rtrim($label, '%'));
    }

    /**
     * Plain text of the answer without the confidence.
     *
     * @param array $response Response.
     * @return string
     */
    public function summarise_answer(array $response): string {
        $parts = [];
        foreach ($this->get_texts($response) as $blankno => $text) {
            $parts[] = isset($this->blanklabels[$blankno]) ? $this->blanklabels[$blankno] . ': ' . $text : $text;
        }
        return implode('; ', $parts);
    }

    #[\Override]
    public function get_correct_response() {
        $response = [];
        foreach ($this->get_answer_fields() as $blankno => $field) {
            $text = $this->get_right_text($blankno);
            if ($text === '') {
                return [];
            }
            $response[$field] = $text;
        }
        return $response + ['confidence' => (string)$this->scale->highest()];
    }

    #[\Override]
    public function get_right_answer_summary() {
        $response = $this->get_correct_response();
        return $response ? $this->summarise_answer($response) : null;
    }

    /**
     * Example of a right answer for an input.
     *
     * @param int $blankno Input number.
     * @return string Empty when the accepted answers are patterns and the teacher gave no model answer.
     */
    protected function get_right_text(int $blankno): string {
        if ($this->modelanswer !== '' && $this->answermode !== answer_evaluator::MULTIBLANK) {
            return $this->modelanswer;
        }
        foreach ($this->answers as $answer) {
            if ($answer->blankno !== $blankno || $answer->fraction < 0.9999999) {
                continue;
            }
            $text = $this->answer_to_text($answer->answer);
            if ($text !== '') {
                return $text;
            }
        }
        return '';
    }

    /**
     * Turns an accepted answer into text a student could type.
     *
     * @param string $answer Accepted answer.
     * @return string Empty when that is not possible.
     */
    protected function answer_to_text(string $answer): string {
        if ($answer === '*') {
            return '';
        }
        if ($this->answermode === answer_evaluator::REGEX) {
            return preg_quote($answer) === $answer ? $answer : '';
        }
        if ($this->answermode === answer_evaluator::NUMERICAL) {
            if ($this->units->mode === unit_config::NONE || !$this->units->units) {
                return $answer;
            }
            $unit = array_key_first($this->units->units);
            return (float)$answer * $this->units->units[$unit] . ' ' . $unit;
        }
        // Unescaped wildcards become spaces, escaped ones plain asterisks.
        $bits = preg_split('/(?<!\\\\)\*+/', $answer);
        return trim(implode(' ', array_map(fn(string $bit): string => str_replace('\*', '*', $bit), $bits)));
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $message = parent::validate_can_regrade_with_other_version($otherversion);
        if ($message) {
            return $message;
        }
        if (count($otherversion->get_answer_fields()) !== count($this->get_answer_fields())) {
            return get_string('regradeissueinputs', 'qtype_confidence');
        }
        if ($otherversion->scale->ui !== $this->scale->ui) {
            return get_string('regradeissueconfidence', 'qtype_confidence');
        }
        return null;
    }

    #[\Override]
    public function classify_response(array $response) {
        $parts = array_keys($this->get_answer_fields());
        if (!$this->is_gradable_response($response)) {
            return array_fill_keys([...$parts, self::CALIBRATION_PART], question_classified_response::no_response());
        }
        $evaluation = $this->evaluate($response);
        $texts = $this->get_texts($response);
        $classified = [];
        foreach ($parts as $blankno) {
            $classified[$blankno] = $texts[$blankno] === '' ? question_classified_response::no_response()
                : new question_classified_response(
                    $evaluation->matches[$blankno]?->id ?? 0,
                    $texts[$blankno],
                    $evaluation->fraction($blankno)
                );
        }
        $group = $this->get_calibration($response);
        $classified[self::CALIBRATION_PART] = new question_classified_response(
            $group,
            get_string('calibration' . $group, 'qtype_confidence'),
            calibration_helper::is_right($group) ? 1 : 0
        );
        return $classified;
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component === 'qtype_confidence' && $filearea === 'answerfeedback') {
            foreach ($this->evaluate($qa->get_last_qt_data())->matches as $answer) {
                if ($answer && $answer->id === (int)reset($args)) {
                    return (bool)$options->feedback;
                }
            }
            return false;
        }
        if ($component === 'question' && $filearea === 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }

    #[\Override]
    public function get_question_definition_for_external_rendering(question_attempt $qa, question_display_options $options) {
        return [
            'inputs' => count($this->get_answer_fields()),
            'confidenceui' => $this->scale->ui,
            'requireconfidence' => $this->requireconfidence,
        ];
    }
}
