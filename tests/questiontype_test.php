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
use qtype_confidence_test_helper as helper;
use question_bank;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

#[CoversClass(\qtype_confidence::class)]
/**
 * Tests for saving, loading, deleting, importing and exporting questions.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \qtype_confidence
 */
final class questiontype_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Every sample is saved, and its right answer earns the full mark.
     */
    public function test_save_and_load(): void {
        foreach (helper::SAMPLES as $which) {
            $question = helper::make($which);
            $this->assertSame($which, $question->answermode);
            $this->assertCount(count(helper::form_data($which)->answer), $question->answers);
            $this->assertCount(2, $question->hints);
            [$fraction] = $question->grade_response($question->get_correct_response());
            $this->assertEqualsWithDelta(1.0, $fraction, 1e-7, $which);
        }
    }

    /**
     * Settings of other answer modes are not stored.
     */
    public function test_unused_settings_are_dropped(): void {
        $question = helper::make('text', ['tolerance' => '5', 'unitmode' => 'required', 'units' => 'm', 'blanklabel1' => 'X']);
        $options = question_bank::load_question_data($question->id)->options;
        $this->assertEquals(0, (float)$options->tolerance);
        $this->assertNull($options->unitconfig);
        $this->assertNull($options->blanklabel1);
        $this->assertSame([], $question->blanklabels);
    }

    /**
     * Custom multipliers are stored, those of a preset come from the preset.
     */
    public function test_custom_payoffs(): void {
        $values = ['payoffright' => ['1', '2', '4'], 'payoffwrong' => ['0', '-1', '-2']];
        $custom = helper::make('text', ['preset' => 'custom'] + $values);
        $this->assertEqualsWithDelta(-0.5, $custom->scorer->fraction(0.0, 3), 1e-7);
        $preset = helper::make('text', $values);
        $this->assertEqualsWithDelta(-0.75, $preset->scorer->fraction(0.0, 3), 1e-7);
    }

    /**
     * Saving again reuses rows, and deleting leaves nothing behind.
     */
    public function test_update_and_delete(): void {
        global $DB;
        $question = helper::make('text');
        $data = question_bank::load_question_data($question->id);
        $form = helper::form_data('text');
        $form->id = $question->id;
        $form->context = \context::instance_by_id($data->contextid);
        $form->answer[1] = '';
        $question->qtype->save_question_options($form);
        $answers = $DB->get_records('qtype_confidence_answers', ['questionid' => $question->id], 'sortorder');
        $this->assertSame(['photosynthesis', '*'], array_column($answers, 'answer'));
        $this->assertSame(array_slice(array_keys($data->options->answers), 0, 2), array_keys($answers));
        $this->assertSame(1, $DB->count_records('qtype_confidence_options', ['questionid' => $question->id]));

        $question->qtype->delete_question($question->id, $data->contextid);
        $this->assertSame(0, $DB->count_records('qtype_confidence_answers', ['questionid' => $question->id]));
        $this->assertSame(0, $DB->count_records('qtype_confidence_options', ['questionid' => $question->id]));
    }

    /**
     * Moodle XML keeps every setting, special characters and feedback files.
     */
    public function test_xml_round_trip(): void {
        global $DB;
        foreach (helper::SAMPLES as $which) {
            $source = question_bank::load_question_data(helper::make($which)->id);
            $first = reset($source->options->answers);
            $DB->set_field('qtype_confidence_answers', 'feedback', '<b>5 &lt; 6</b> <img src="@@PLUGINFILE@@/a.txt">', [
                'id' => $first->id,
            ]);
            get_file_storage()->create_file_from_string([
                'contextid' => $source->contextid, 'component' => 'qtype_confidence', 'filearea' => 'answerfeedback',
                'itemid' => $first->id, 'filepath' => '/', 'filename' => 'a.txt',
            ], 'content');
            question_bank::notify_question_edited($source->id);
            $source = question_bank::load_question_data($source->id);

            $format = new \qformat_xml();
            $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz>' . $format->writequestion($source) . '</quiz>';
            $imported = $format->readquestions([$xml]);
            $this->assertCount(1, $imported);
            $form = $imported[0];
            $category = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question_category();
            $form->category = $category->id . ',' . $category->contextid;
            $form->context = \context::instance_by_id($category->contextid);
            $saved = question_bank::get_qtype('confidence')->save_question((object)['qtype' => 'confidence'], $form);

            $copy = question_bank::load_question_data($saved->id);
            foreach (array_keys((array)$source->options) as $field) {
                if (!in_array($field, ['id', 'questionid', 'answers'], true)) {
                    $this->assertEquals($source->options->$field, $copy->options->$field, "$which $field");
                }
            }
            $strip = fn(\stdClass $row): array => array_diff_key((array)$row, ['id' => 0, 'questionid' => 0]);
            $this->assertEquals(
                array_map($strip, array_values($source->options->answers)),
                array_map($strip, array_values($copy->options->answers)),
                $which
            );
            $this->assertCount(1, get_file_storage()->get_area_files(
                $copy->contextid,
                'qtype_confidence',
                'answerfeedback',
                array_key_first($copy->options->answers),
                'id',
                false
            ));
        }
    }
}
