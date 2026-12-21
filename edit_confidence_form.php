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
 * Editing form of the confidence question type.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_confidence\evaluator\accepted_answer;
use qtype_confidence\evaluator\answer_evaluator;
use qtype_confidence\grading\scorer;
use qtype_confidence\local\payoff;
use qtype_confidence\local\scale;
use qtype_confidence\local\unit_config;
use qtype_confidence\output\payoff_simulator;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/confidence/questiontype.php');

/**
 * Editing form for confidence questions.
 *
 * Only the fields the chosen answer mode and scoring need are shown.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_confidence_edit_form extends question_edit_form {
    /** @var int Largest number of payoff rows. */
    private const MAX_ROWS = 5;

    #[\Override]
    public function qtype() {
        return 'confidence';
    }

    #[\Override]
    protected function definition_inner($mform) {
        $this->add_answer_settings($mform);
        $this->add_answer_rows($mform);
        $this->add_confidence_settings($mform);
        $this->add_custom_payoffs($mform);
        $this->add_quadratic_settings($mform);
        $this->add_simulator($mform);
        $this->add_interactive_settings();
    }

    /**
     * Adds a select whose options are language strings named after their values.
     *
     * @param MoodleQuickForm $mform Form.
     * @param string $name Field name, also the prefix of the option strings.
     * @param string[] $values Option values.
     * @param string|null $default Default value.
     */
    private function add_menu(MoodleQuickForm $mform, string $name, array $values, ?string $default): void {
        $options = [];
        foreach ($values as $value) {
            $options[$value] = get_string($name . $value, 'qtype_confidence');
        }
        $mform->addElement('select', $name, get_string($name, 'qtype_confidence'), $options);
        $mform->addHelpButton($name, $name, 'qtype_confidence');
        $mform->setDefault($name, $default);
    }

    /**
     * Default of a field: the author's last choice, else the site setting.
     *
     * @param string $name Field name.
     * @param string $fallback Value used when neither exists.
     * @return string
     */
    private function default_for(string $name, string $fallback): string {
        $site = get_config('qtype_confidence', $name);
        return (string)$this->get_default_value($name, $site === false ? $fallback : (string)$site);
    }

    /**
     * Adds the settings that decide how the answer is checked.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_answer_settings(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'answersettingshdr', get_string('answersettings', 'qtype_confidence'));
        $mform->setExpanded('answersettingshdr');
        $this->add_menu(
            $mform,
            'answermode',
            answer_evaluator::MODES,
            $this->default_for('answermode', answer_evaluator::TEXT)
        );
        $mform->addElement('selectyesno', 'usecase', get_string('usecase', 'qtype_confidence'));
        $mform->hideIf('usecase', 'answermode', 'eq', answer_evaluator::NUMERICAL);

        $mform->addElement('text', 'tolerance', get_string('tolerance', 'qtype_confidence'), ['size' => 10]);
        $mform->setType('tolerance', PARAM_RAW_TRIMMED);
        $mform->setDefault('tolerance', '0');
        $mform->addHelpButton('tolerance', 'tolerance', 'qtype_confidence');
        $mform->hideIf('tolerance', 'answermode', 'neq', answer_evaluator::NUMERICAL);
        $this->add_menu($mform, 'unitmode', unit_config::MODES, unit_config::NONE);
        $mform->hideIf('unitmode', 'answermode', 'neq', answer_evaluator::NUMERICAL);
        $mform->addElement('textarea', 'units', get_string('units', 'qtype_confidence'), ['rows' => 3, 'cols' => 30]);
        $mform->setType('units', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('units', 'units', 'qtype_confidence');
        $mform->hideIf('units', 'answermode', 'neq', answer_evaluator::NUMERICAL);
        $mform->hideIf('units', 'unitmode', 'eq', unit_config::NONE);

        foreach ([1, 2] as $blankno) {
            $name = 'blanklabel' . $blankno;
            $mform->addElement('text', $name, get_string('blanklabel', 'qtype_confidence', $blankno), ['size' => 40]);
            $mform->setType($name, PARAM_TEXT);
            $mform->addRule($name, get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
            $mform->hideIf($name, 'answermode', 'neq', answer_evaluator::MULTIBLANK);
        }
    }

    /**
     * Adds the accepted answers and the model answer.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_answer_rows(MoodleQuickForm $mform): void {
        $this->add_per_answer_fields(
            $mform,
            get_string('answerno', 'qtype_confidence', '{no}'),
            question_bank::fraction_options(),
            3,
            2
        );
        $mform->addElement('text', 'modelanswer', get_string('modelanswer', 'qtype_confidence'), ['size' => 40]);
        $mform->setType('modelanswer', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('modelanswer', 'modelanswer', 'qtype_confidence');
        $mform->hideIf('modelanswer', 'answermode', 'eq', answer_evaluator::MULTIBLANK);
    }

    #[\Override]
    protected function get_per_answer_fields($mform, $label, $gradeoptions, &$repeatedoptions, &$answersoption) {
        $repeatedoptions['answer']['type'] = PARAM_RAW;
        $repeatedoptions['fraction']['default'] = 0;
        $repeatedoptions['blankno']['default'] = 1;
        $repeatedoptions['blankno']['hideif'] = ['answermode', 'neq', answer_evaluator::MULTIBLANK];
        $answersoption = 'answers';
        $blanks = [];
        foreach ([1, 2] as $blankno) {
            $blanks[$blankno] = get_string('blankdefault', 'qtype_confidence', $blankno);
        }
        return [
            $mform->createElement('group', 'answeroptions', $label, [
                $mform->createElement('text', 'answer', $label, ['size' => 40]),
                $mform->createElement('select', 'blankno', get_string('blankno', 'qtype_confidence'), $blanks),
                $mform->createElement('select', 'fraction', get_string('gradenoun'), $gradeoptions),
            ], null, false),
            $mform->createElement(
                'editor',
                'feedback',
                get_string('feedback', 'question'),
                ['rows' => 3],
                $this->editoroptions
            ),
        ];
    }

    /**
     * Adds the confidence input and the general scoring settings.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_confidence_settings(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'confidencehdr', get_string('confidencesettings', 'qtype_confidence'));
        $mform->setExpanded('confidencehdr');
        $this->add_menu($mform, 'confidenceui', scale::ALL, $this->default_for('confidenceui', scale::TIERS3));
        $this->add_menu($mform, 'gradingmethod', scorer::METHODS, $this->default_for('gradingmethod', scorer::MATRIX));
        $this->add_menu($mform, 'preset', payoff::PRESETS, $this->default_for('preset', payoff::GARDNER));
        $mform->hideIf('preset', 'gradingmethod', 'neq', scorer::MATRIX);
        $this->add_menu($mform, 'floormode', scorer::FLOORS, $this->default_for('floormode', scorer::FLOOR_ZERO));
        foreach (['requireconfidence' => $this->default_for('requireconfidence', '1'), 'normalise' => '1'] as $name => $default) {
            $mform->addElement('selectyesno', $name, get_string($name, 'qtype_confidence'));
            $mform->setDefault($name, $default);
            $mform->addHelpButton($name, $name, 'qtype_confidence');
        }
    }

    /**
     * Adds the multipliers of the custom payoff matrix.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_custom_payoffs(MoodleQuickForm $mform): void {
        $defaults = array_map(
            fn(array $values): array => array_pad($values, self::MAX_ROWS, end($values)),
            payoff::preset_values(payoff::GARDNER, 3)
        );
        foreach (range(1, self::MAX_ROWS) as $row) {
            $elements = [];
            foreach (['right', 'wrong'] as $side) {
                $name = "payoff{$side}[" . ($row - 1) . ']';
                $label = get_string('payoff' . $side, 'qtype_confidence');
                $elements[] = $mform->createElement('static', "payofflabel{$side}{$row}", '', $label);
                $elements[] = $mform->createElement('text', $name, $label, ['size' => 5]);
                $mform->setType($name, PARAM_RAW_TRIMMED);
                $mform->setDefault($name, (string)$defaults[$side][$row - 1]);
            }
            $group = 'payoffrow' . $row;
            $mform->addGroup($elements, $group, get_string('payoffrow', 'qtype_confidence', $row), ' ', false);
            $mform->addHelpButton($group, 'payoffrow', 'qtype_confidence');
            $mform->hideIf($group, 'preset', 'neq', payoff::CUSTOM);
            $mform->hideIf($group, 'gradingmethod', 'neq', scorer::MATRIX);
            if ($row > 3) {
                $mform->hideIf($group, 'confidenceui', 'neq', scale::TIERS5);
            }
        }
    }

    /**
     * Adds the settings of the quadratic rule.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_quadratic_settings(MoodleQuickForm $mform): void {
        $mform->addElement('selectyesno', 'doubtcredit', get_string('doubtcredit', 'qtype_confidence'));
        $mform->addHelpButton('doubtcredit', 'doubtcredit', 'qtype_confidence');
        $mform->hideIf('doubtcredit', 'gradingmethod', 'neq', scorer::BRIER);
        foreach (['briermax' => '1', 'briermin' => '-1'] as $name => $default) {
            $mform->addElement('text', $name, get_string($name, 'qtype_confidence'), ['size' => 5]);
            $mform->setType($name, PARAM_RAW_TRIMMED);
            $mform->setDefault($name, $default);
            $mform->addHelpButton($name, $name, 'qtype_confidence');
            $mform->hideIf($name, 'gradingmethod', 'neq', scorer::BRIER);
        }
        $mform->hideIf('briermin', 'doubtcredit', 'eq', 0);
    }

    /**
     * Adds the live payoff preview.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_simulator(MoodleQuickForm $mform): void {
        global $PAGE;
        $output = $PAGE->get_renderer('core');
        $context = (new payoff_simulator())->export_for_template($output);
        $html = $output->render_from_template('qtype_confidence/payoff_simulator', $context);
        $mform->addElement('static', 'payoffsimulator', get_string('payoffsimulator', 'qtype_confidence'), $html);
        $PAGE->requires->js_call_amd('qtype_confidence/author_simulator', 'init', [$context['id']]);
    }

    #[\Override]
    protected function get_more_choices_string() {
        return get_string('addmoreanswers', 'qtype_confidence');
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_hints($question);
        if (empty($question->options)) {
            return $question;
        }
        $options = $question->options;
        foreach (
            ['answermode', 'usecase', 'confidenceui', 'requireconfidence', 'gradingmethod', 'floormode',
                'blanklabel1', 'blanklabel2', 'modelanswer'] as $field
        ) {
            $question->$field = $options->$field;
        }
        $question->tolerance = (string)(float)$options->tolerance;
        $units = unit_config::from_json($options->unitconfig);
        $question->unitmode = $units->mode;
        $question->units = $units->to_text();

        $payoff = payoff::from_json($options->payoffconfig, (new scale($options->confidenceui))->count_rows());
        $question->preset = $payoff->preset;
        foreach ($payoff->right as $row => $value) {
            $question->{"payoffright[{$row}]"} = (string)$value;
            $question->{"payoffwrong[{$row}]"} = (string)$payoff->wrong[$row];
        }
        $question->briermin = (string)$payoff->min;
        $question->briermax = (string)$payoff->max;
        $question->doubtcredit = (int)$payoff->doubtcredit;
        $question->normalise = (int)$payoff->normalise;
        return $this->preprocess_answers($question);
    }

    /**
     * Prepares the accepted answers for the repeated fields.
     *
     * @param stdClass $question Question data.
     * @return stdClass
     */
    private function preprocess_answers(stdClass $question): stdClass {
        foreach (array_values($question->options->answers) as $key => $answer) {
            $question->answer[$key] = $answer->answer;
            $question->blankno[$key] = (int)$answer->blankno;
            $question->fraction[$key] = 0 + $answer->fraction;
            // Repeated elements set their defaults under these names, which would win over the values above.
            unset($this->_form->_defaultValues["fraction[{$key}]"], $this->_form->_defaultValues["blankno[{$key}]"]);
            $draftitemid = file_get_submitted_draft_itemid('feedback[' . $key . ']');
            $question->feedback[$key] = [
                'text' => file_prepare_draft_area(
                    $draftitemid,
                    $this->context->id,
                    'qtype_confidence',
                    'answerfeedback',
                    empty($answer->id) ? null : (int)$answer->id,
                    $this->fileoptions,
                    $answer->feedback
                ),
                'format' => $answer->feedbackformat,
                'itemid' => $draftitemid,
            ];
        }
        return $question;
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $errors += $this->validate_answers($data);
        if ($data['answermode'] === answer_evaluator::NUMERICAL) {
            $errors += $this->validate_number_settings($data);
        }
        if (!$errors && $data['answermode'] !== answer_evaluator::MULTIBLANK) {
            $errors += $this->validate_model_answer($data);
        }
        if ($data['gradingmethod'] === scorer::BRIER) {
            $errors += $this->validate_quadratic($data);
        } else if (($data['preset'] ?? '') === payoff::CUSTOM) {
            $errors += $this->validate_custom_payoffs($data);
        }
        return $errors;
    }

    /**
     * Checks the accepted answers.
     *
     * @param array $data Submitted data.
     * @return array<string, string> Errors.
     */
    private function validate_answers(array $data): array {
        $errors = [];
        $multiblank = $data['answermode'] === answer_evaluator::MULTIBLANK;
        $missing = $multiblank ? [1 => 1, 2 => 2] : [1 => 1];
        foreach ($data['answer'] as $key => $text) {
            $error = $this->answer_error($data, $key, trim($text));
            if ($error !== null) {
                $errors["answeroptions[{$key}]"] = $error;
            }
            if (trim($text) !== '' && $data['fraction'][$key] == 1) {
                unset($missing[$multiblank ? (int)($data['blankno'][$key] ?? 1) : 1]);
            }
        }
        if ($missing) {
            $string = $multiblank ? 'errornofullmarkblank' : 'errornofullmark';
            $errors['answeroptions[0]'] ??= get_string($string, 'qtype_confidence', reset($missing));
        }
        return $errors;
    }

    /**
     * Problem with a single accepted answer.
     *
     * @param array $data Submitted data.
     * @param int $key Row.
     * @param string $text Trimmed answer.
     * @return string|null Null when the row is fine.
     */
    private function answer_error(array $data, int $key, string $text): ?string {
        $mode = $data['answermode'];
        if ($text === '') {
            $used = $data['fraction'][$key] != 0 || !html_is_blank($data['feedback'][$key]['text']);
            return $used ? get_string('errornoanswer', 'qtype_confidence') : null;
        }
        if ($mode === answer_evaluator::NUMERICAL && $text !== '*' && answer_evaluator::parse_number($text) === null) {
            return get_string('errornotanumber', 'qtype_confidence');
        }
        if ($mode === answer_evaluator::REGEX && !answer_evaluator::is_valid_pattern($text)) {
            return get_string('errorpattern', 'qtype_confidence');
        }
        return null;
    }

    /**
     * Checks tolerance and units.
     *
     * @param array $data Submitted data.
     * @return array<string, string> Errors.
     */
    private function validate_number_settings(array $data): array {
        $errors = [];
        $tolerance = answer_evaluator::parse_number($data['tolerance'] ?? '');
        if ($tolerance === null || $tolerance < 0) {
            $errors['tolerance'] = get_string('errortolerance', 'qtype_confidence');
        }
        if (($data['unitmode'] ?? unit_config::NONE) !== unit_config::NONE && !unit_config::parse_text($data['units'] ?? '')) {
            $errors['units'] = get_string('errorunits', 'qtype_confidence');
        }
        return $errors;
    }

    /**
     * Checks that the model answer earns full credit.
     *
     * @param array $data Submitted data without other errors in the answers.
     * @return array<string, string> Errors.
     */
    private function validate_model_answer(array $data): array {
        if (trim($data['modelanswer'] ?? '') === '') {
            return [];
        }
        $answers = [];
        foreach ($data['answer'] as $key => $text) {
            if (trim($text) !== '') {
                $number = $data['answermode'] === answer_evaluator::NUMERICAL ? answer_evaluator::parse_number($text) : null;
                $text = $number === null ? trim($text) : (string)$number;
                $answers[] = new accepted_answer(0, 1, $text, (float)$data['fraction'][$key]);
            }
        }
        $evaluator = new answer_evaluator(
            $data['answermode'],
            $answers,
            !empty($data['usecase']),
            answer_evaluator::parse_number($data['tolerance'] ?? '') ?? 0.0,
            question_bank::get_qtype('confidence')->build_units((object)$data)
        );
        if ($evaluator->evaluate([1 => $data['modelanswer']])->accuracy < 1) {
            return ['modelanswer' => get_string('errormodelanswer', 'qtype_confidence')];
        }
        return [];
    }

    /**
     * Reads a multiplier.
     *
     * @param mixed $raw Submitted value.
     * @return float|null Null when it is not a number within the limits.
     */
    private function read_multiplier(mixed $raw): ?float {
        $value = unformat_float((string)$raw, true);
        return is_numeric($value) && abs((float)$value) <= payoff::LIMIT ? (float)$value : null;
    }

    /**
     * Checks the settings of the quadratic rule.
     *
     * @param array $data Submitted data.
     * @return array<string, string> Errors.
     */
    private function validate_quadratic(array $data): array {
        $max = $this->read_multiplier($data['briermax'] ?? '');
        if ($max === null || $max <= 0) {
            return ['briermax' => get_string('errorbriermax', 'qtype_confidence', payoff::LIMIT)];
        }
        $min = $this->read_multiplier($data['briermin'] ?? '');
        if (!empty($data['doubtcredit']) && ($min === null || $min >= $max)) {
            return ['briermin' => get_string('errorbriermin', 'qtype_confidence', payoff::LIMIT)];
        }
        return [];
    }

    /**
     * Checks the custom payoff matrix.
     *
     * @param array $data Submitted data.
     * @return array<string, string> Errors.
     */
    private function validate_custom_payoffs(array $data): array {
        $errors = [];
        $best = 0;
        $rows = (new scale($data['confidenceui']))->count_rows();
        foreach (range(1, $rows) as $row) {
            $right = $this->read_multiplier($data['payoffright'][$row - 1] ?? '');
            $wrong = $this->read_multiplier($data['payoffwrong'][$row - 1] ?? '');
            if ($right === null || $wrong === null) {
                $errors['payoffrow' . $row] = get_string('errorpayoffnumber', 'qtype_confidence', payoff::LIMIT);
            } else if ($right < 0 || $wrong > $right) {
                $errors['payoffrow' . $row] = get_string('errorpayofforder', 'qtype_confidence');
            }
            $best = max($best, $right ?? 0);
        }
        if (!$errors && $best <= 0) {
            $errors['payoffrow1'] = get_string('errorpayoffnone', 'qtype_confidence');
        }
        return $errors;
    }
}
