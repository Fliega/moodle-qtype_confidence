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

namespace qtype_confidence;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use qtype_confidence_test_helper as helper;
use question_bank;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');
require_once($CFG->dirroot . '/question/type/confidence/edit_confidence_form.php');

#[CoversClass(\qtype_confidence_edit_form::class)]
/**
 * Tests for the editing form.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence_edit_form
 */
final class edit_form_test extends \advanced_testcase {
    /**
     * Form for a saved sample.
     *
     * @param string $which Sample name.
     * @return \qtype_confidence_edit_form
     */
    private function form(string $which): \qtype_confidence_edit_form {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $this->setAdminUser();
        $data = question_bank::load_question_data(helper::make($which)->id);
        $category = (object)['id' => $data->category, 'contextid' => $data->contextid];
        $form = helper::get_question_editing_form($category, $data);
        $form->set_data($data);
        return $form;
    }

    /**
     * Valid samples have no errors, and the form shows the saved values.
     */
    public function test_samples(): void {
        foreach (helper::SAMPLES as $which) {
            $form = $this->form($which);
            $this->assertSame([], $form->validation((array)helper::form_data($which) + ['category' => '1,1'], []), $which);
            $dom = new \DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">' . $form->render());
            $xpath = new \DOMXPath($dom);
            $this->assertSame(1.0, $xpath->evaluate('count(//*[@data-qconf-simulator])'));
            $data = helper::form_data($which);
            foreach ($data->answer as $key => $answer) {
                $this->assertSame($answer, $xpath->evaluate("string(//input[@name='answer[$key]']/@value)"));
                $selected = $xpath->evaluate("string(//select[@name='fraction[$key]']/option[@selected]/@value)");
                $this->assertEquals($data->fraction[$key], (float)$selected);
            }
            $this->assertSame($data->tolerance, $xpath->evaluate("string(//input[@name='tolerance']/@value)"));
            $this->assertSame($data->preset, $xpath->evaluate("string(//select[@name='preset']/option[@selected]/@value)"));
            $expected = ['text' => '2', 'numerical' => '2', 'regex' => '0.9', 'multiblank' => '1'][$which];
            $this->assertSame($expected, $xpath->evaluate("string(//input[@name='payoffright[2]']/@value)"), $which);
        }
    }

    /**
     * A label with a comparison sign is stored as it was typed.
     */
    public function test_labels_are_not_cut(): void {
        $form = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($this->form('multiblank'));
        foreach (['blanklabel1', 'blanklabel2'] as $name) {
            $type = $form->getCleanType($name, '');
            $this->assertSame('p<0.05 & n>3', clean_param(' p<0.05 & n>3 ', $type));
        }
    }

    /**
     * Cases with one mistake each.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'no full mark' => ['text', ['fraction' => [0.5, 0.5, 0]], 'answeroptions[0]'],
            'grade without answer' => ['text', ['answer' => ['a', '', '*']], 'answeroptions[1]'],
            'second input without full mark' => ['multiblank', ['fraction' => [1, 0.5, 0.5]], 'answeroptions[0]'],
            'broken pattern' => ['regex', ['answer' => ['(', 'O']], 'answeroptions[0]'],
            'not a number' => ['numerical', ['answer' => ['nine', '1']], 'answeroptions[0]'],
            'decimal comma' => ['numerical', ['answer' => ['9,81', '1']], 'answeroptions[0]'],
            'tolerance with a comma' => ['numerical', ['tolerance' => '0,1'], 'tolerance'],
            'negative tolerance' => ['numerical', ['tolerance' => '-1'], 'tolerance'],
            'units missing' => ['numerical', ['units' => ''], 'units'],
            'units broken' => ['numerical', ['units' => 'm = x'], 'units'],
            'model answer is wrong' => ['regex', ['modelanswer' => 'CO'], 'modelanswer'],
            'highest multiplier' => ['numerical', ['briermax' => '0'], 'briermax'],
            'lowest multiplier' => ['numerical', ['doubtcredit' => 1, 'briermin' => '1'], 'briermin'],
            'multiplier not a number' => ['text', ['preset' => 'custom', 'payoffright' => ['1', 'x', '2']], 'payoffrow2'],
            'wrong beats right' => ['text', ['preset' => 'custom', 'payoffwrong' => ['0', '0', '3']], 'payoffrow3'],
            'nothing to earn' => ['text', ['preset' => 'custom', 'payoffright' => ['0', '0', '0']], 'payoffrow1'],
        ];
    }

    /**
     * Every mistake is reported at its field, and nowhere else.
     *
     * @dataProvider invalid_provider
     * @param string $which Sample name.
     * @param array $changes Changed fields.
     * @param string $element Element with the error.
     */
    #[DataProvider('invalid_provider')]
    public function test_invalid_input(string $which, array $changes, string $element): void {
        $data = array_merge((array)helper::form_data($which), ['category' => '1,1'], $changes);
        $this->assertSame([$element], array_keys($this->form($which)->validation($data, [])));
    }
}
