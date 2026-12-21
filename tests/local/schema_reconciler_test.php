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

namespace qtype_confidence\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/confidence/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_confidence\local\schema_reconciler::class)]
/**
 * Tests for the repair of tables left by development builds.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_confidence\local\schema_reconciler
 */
final class schema_reconciler_test extends \advanced_testcase {
    /** @var string Options table. */
    private const OPTIONS = 'qtype_confidence_options';

    /**
     * A table that lacks fields is rebuilt and keeps its rows; a second repair adds fields in place.
     */
    public function test_rebuild_and_add_fields(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $dbman = $DB->get_manager();
        $question = \qtype_confidence_test_helper::make('regex');
        $this->assertSame([], schema_reconciler::reconcile());

        $table = new \xmldb_table(self::OPTIONS);
        $dbman->drop_field($table, new \xmldb_field('modelanswer'));
        $legacy = schema_reconciler::legacy_name(self::OPTIONS);
        try {
            $notices = schema_reconciler::reconcile();
            $this->assertCount(1, $notices);
            $this->assertStringContainsString('modelanswer', $notices[0]);
            $this->assertSame('qtype_confidence_old_options', $legacy);
            $this->assertSame([$legacy], schema_reconciler::legacy_tables());
            $record = $DB->get_record(self::OPTIONS, ['questionid' => $question->id], '*', MUST_EXIST);
            $this->assertSame('regex', $record->answermode);
            $this->assertNull($record->modelanswer);
            $this->assertSame(1, $DB->count_records($legacy));

            // With the renamed copy in place, a second repair adds the field without touching the copy.
            $dbman->drop_field($table, new \xmldb_field('blanklabel2'));
            $notices = schema_reconciler::reconcile();
            $this->assertCount(1, $notices);
            $this->assertStringContainsString('blanklabel2', $notices[0]);
            $this->assertTrue($dbman->field_exists(self::OPTIONS, 'blanklabel2'));
            $this->assertSame([$legacy], schema_reconciler::legacy_tables());
            $data = (object)['id' => $question->id];
            \question_bank::get_qtype('confidence')->get_question_options($data);
            $this->assertSame('regex', $data->options->answermode);
        } finally {
            $dbman->drop_table(new \xmldb_table($legacy));
        }
    }

    /**
     * A missing table is created again.
     */
    public function test_missing_table(): void {
        global $DB;
        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $dbman->drop_table(new \xmldb_table('qtype_confidence_answers'));
        $this->assertCount(1, schema_reconciler::reconcile());
        $this->assertTrue($dbman->table_exists('qtype_confidence_answers'));
        $this->assertSame([], schema_reconciler::legacy_tables());
    }
}
