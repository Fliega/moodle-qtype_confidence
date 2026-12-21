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
 * Test helper of the confidence question type.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/confidence/questiontype.php');

/**
 * Builds sample questions for tests and the question generator.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_confidence_test_helper extends question_test_helper {
    /** @var string[] Names of the samples. */
    public const SAMPLES = ['text', 'numerical', 'regex', 'multiblank'];

    #[\Override]
    public function get_test_questions() {
        return self::SAMPLES;
    }

    /**
     * Form data as submitted by the editing form.
     *
     * @param string $which Sample name.
     * @return stdClass
     */
    public static function form_data(string $which): stdClass {
        $html = fn(string $text): array => ['text' => $text, 'format' => FORMAT_HTML];
        $form = [
            'name' => 'Sample ' . $which,
            'questiontext' => $html('What is it?'),
            'generalfeedback' => $html('Read chapter 3.'),
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'answermode' => $which,
            'usecase' => 0,
            'tolerance' => '0',
            'unitmode' => 'none',
            'units' => '',
            'blanklabel1' => '',
            'blanklabel2' => '',
            'modelanswer' => '',
            'confidenceui' => 'tiers3',
            'requireconfidence' => 1,
            'gradingmethod' => 'matrix',
            'preset' => 'gardner',
            'floormode' => 'negative',
            'normalise' => 1,
            'payoffright' => ['1', '1.5', '2', '2', '2'],
            'payoffwrong' => ['0', '-0.5', '-1.5', '-1.5', '-1.5'],
            'doubtcredit' => 0,
            'briermin' => '-1',
            'briermax' => '1',
            'hint' => [$html('Think again.'), $html('It starts with a P.')],
        ];
        $rows = match ($which) {
            'numerical' => [['9.81', 1, 1, 'Exactly.'], ['98.1', 1, 0, 'Check the decimal point.']],
            'regex' => [['H\d+O', 1, 1, ''], ['.*O', 1, 0.5, 'Which element is missing?']],
            'multiblank' => [['pneumonia', 1, 1, ''], ['antibiotic*', 2, 1, ''], ['rest', 2, 0.5, 'Rest is not enough.']],
            default => [['photosynthesis', 1, 1, 'Well done.'], ['photo*', 1, 0.5, 'Almost.'], ['*', 1, 0, 'No.']],
        };
        $form = array_merge($form, match ($which) {
            'numerical' => ['tolerance' => '0.01', 'unitmode' => 'optional', 'units' => "m/s^2 = 1\ncm/s^2 = 100",
                'gradingmethod' => 'brier', 'confidenceui' => 'slider'],
            'regex' => ['modelanswer' => 'H2O', 'confidenceui' => 'tiers5', 'preset' => 'gentle', 'usecase' => 1],
            'multiblank' => ['blanklabel1' => 'Diagnosis', 'blanklabel2' => 'Treatment', 'preset' => 'safety'],
            default => [],
        });
        foreach ($rows as $key => [$answer, $blankno, $fraction, $feedback]) {
            $form['answer'][$key] = $answer;
            $form['blankno'][$key] = $blankno;
            $form['fraction'][$key] = $fraction;
            $form['feedback'][$key] = $html($feedback);
        }
        return (object)$form;
    }

    /**
     * Form data for the question generator: text sample.
     *
     * @return stdClass
     */
    public function get_confidence_question_form_data_text() {
        return self::form_data('text');
    }

    /**
     * Form data for the question generator: number sample.
     *
     * @return stdClass
     */
    public function get_confidence_question_form_data_numerical() {
        return self::form_data('numerical');
    }

    /**
     * Form data for the question generator: pattern sample.
     *
     * @return stdClass
     */
    public function get_confidence_question_form_data_regex() {
        return self::form_data('regex');
    }

    /**
     * Form data for the question generator: sample with two answers.
     *
     * @return stdClass
     */
    public function get_confidence_question_form_data_multiblank() {
        return self::form_data('multiblank');
    }

    /**
     * Saves a sample and loads it as a question object.
     *
     * @param string $which Sample name.
     * @param array $changes Form fields to change.
     * @return qtype_confidence_question
     */
    public static function make(string $which, array $changes = []): qtype_confidence_question {
        $generator = \phpunit_util::get_data_generator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $saved = $generator->create_question('confidence', $which, ['category' => $category->id] + $changes);
        return question_bank::load_question($saved->id);
    }
}
