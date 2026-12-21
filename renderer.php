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
 * Renderer of the confidence question type.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_confidence\evaluator\calibration_helper;

/**
 * Generates the output for confidence questions.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_confidence_renderer extends qtype_renderer {
    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_confidence_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $output = html_writer::div($question->format_questiontext($qa), 'qtext');
        $output .= html_writer::start_div('ablock qconf');
        foreach ($question->get_answer_fields() as $blankno => $field) {
            $output .= $this->answer_input($qa, $options, $blankno, $field);
        }
        $output .= $question->scale->is_slider()
            ? $this->confidence_percentage($qa, $options)
            : $this->confidence_levels($qa, $options);
        $output .= html_writer::end_div();
        if ($qa->get_state() === question_state::$invalid) {
            $output .= html_writer::div($question->get_validation_error($response), 'validationerror');
        }
        return $output;
    }

    /**
     * Text input for one answer.
     *
     * @param question_attempt $qa Question attempt.
     * @param question_display_options $options Display options.
     * @param int $blankno Input number.
     * @param string $field Response variable.
     * @return string
     */
    protected function answer_input(
        question_attempt $qa,
        question_display_options $options,
        int $blankno,
        string $field
    ): string {
        $question = $qa->get_question();
        $name = $qa->get_qt_field_name($field);
        $attributes = [
            'type' => 'text',
            'name' => $name,
            'id' => $name,
            'value' => (string)$qa->get_last_qt_var($field),
            'size' => 40,
            'class' => 'form-control d-inline-block w-auto mw-100',
            'autocomplete' => 'off',
        ];
        if ($options->readonly) {
            $attributes['readonly'] = 'readonly';
        }
        $icon = '';
        if ($options->correctness) {
            $fraction = $question->evaluate($qa->get_last_qt_data())->fraction($blankno);
            $attributes['class'] .= ' ' . $this->feedback_class($fraction);
            $icon = $this->feedback_image($fraction);
        }
        $label = isset($question->blanklabels[$blankno])
            ? format_string($question->blanklabels[$blankno]) : get_string('answer', 'question');
        return html_writer::div(
            html_writer::label($options->add_question_identifier_to_label($label), $name, false, ['class' => 'me-2'])
                . html_writer::empty_tag('input', $attributes) . $icon,
            'mb-3'
        );
    }

    /**
     * Radio buttons for the confidence levels.
     *
     * @param question_attempt $qa Question attempt.
     * @param question_display_options $options Display options.
     * @return string
     */
    protected function confidence_levels(question_attempt $qa, question_display_options $options): string {
        $scale = $qa->get_question()->scale;
        $name = $qa->get_qt_field_name('confidence');
        $current = $scale->parse($qa->get_last_qt_var('confidence'));
        $buttons = '';
        foreach ($scale->values() as $value) {
            $attributes = [
                'type' => 'radio',
                'name' => $name,
                'id' => $name . $value,
                'value' => $value,
                'class' => 'form-check-input',
            ];
            if ($value === $current) {
                $attributes['checked'] = 'checked';
            }
            if ($options->readonly) {
                $attributes['disabled'] = 'disabled';
            }
            $buttons .= html_writer::div(
                html_writer::empty_tag('input', $attributes)
                    . html_writer::label($scale->label($value), $name . $value, false, ['class' => 'form-check-label']),
                'form-check form-check-inline'
            );
        }
        $legend = $options->add_question_identifier_to_label(get_string('confidencequestion', 'qtype_confidence'));
        return html_writer::tag('fieldset', html_writer::tag('legend', $legend, ['class' => 'fs-6']) . $buttons);
    }

    /**
     * Number input for a confidence percentage.
     *
     * @param question_attempt $qa Question attempt.
     * @param question_display_options $options Display options.
     * @return string
     */
    protected function confidence_percentage(question_attempt $qa, question_display_options $options): string {
        $name = $qa->get_qt_field_name('confidence');
        $attributes = [
            'type' => 'number',
            'name' => $name,
            'id' => $name,
            'min' => 0,
            'max' => 100,
            'step' => 1,
            'value' => $qa->get_question()->scale->parse($qa->get_last_qt_var('confidence')) ?? '',
            'class' => 'form-control d-inline-block w-auto',
        ];
        if ($options->readonly) {
            $attributes['readonly'] = 'readonly';
        }
        $label = $options->add_question_identifier_to_label(get_string('confidencepercent', 'qtype_confidence'));
        return html_writer::label($label, $name, false, ['class' => 'me-2']) . html_writer::empty_tag('input', $attributes);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        $question = $qa->get_question();
        $output = '';
        foreach ($question->evaluate($qa->get_last_qt_data())->matches as $answer) {
            if ($answer && $answer->feedback !== '') {
                $output .= html_writer::div($question->format_text(
                    $answer->feedback,
                    $answer->feedbackformat,
                    $qa,
                    'qtype_confidence',
                    'answerfeedback',
                    $answer->id
                ));
            }
        }
        return $output . $this->coaching($qa);
    }

    /**
     * Tip on how well the student judged their own answer.
     *
     * @param question_attempt $qa Question attempt.
     * @return string Empty when coaching is off or there is no answer.
     */
    protected function coaching(question_attempt $qa): string {
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        if (get_config('qtype_confidence', 'showcoaching') === '0' || !$question->is_gradable_response($response)) {
            return '';
        }
        $group = $question->get_calibration($response);
        $heading = html_writer::div(
            get_string('coachheading', 'qtype_confidence', get_string('calibration' . $group, 'qtype_confidence')),
            'fw-semibold'
        );
        return html_writer::div(
            $heading . html_writer::div(get_string('coach' . $group, 'qtype_confidence')),
            'qconf-coach mt-2 p-2 border-start border-3 bg-body-tertiary border-' . calibration_helper::TONES[$group],
            ['data-qconf-calibration' => $group]
        );
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        $summary = $qa->get_question()->get_right_answer_summary();
        return $summary === null ? '' : get_string('correctansweris', 'qtype_confidence', s($summary));
    }
}
