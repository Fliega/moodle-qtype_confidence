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
 * Restore of confidence questions.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_confidence\evaluator\answer_evaluator;

/**
 * Restores the options and the accepted answers of confidence questions.
 *
 * Responses hold the typed text and the confidence level, never answer ids, so attempts need no
 * recoding. Values are cleaned like submitted form data because backup files can be edited
 * outside Moodle.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_confidence_plugin extends restore_qtype_plugin {
    /** @var string Mapping of options ids, used by the link decoder. */
    private const OPTIONS_MAPPING = 'qtype_confidence_options';

    /** @var string Mapping of answer ids, also used for the feedback files. */
    private const ANSWER_MAPPING = 'qtype_confidence_answers';

    /**
     * Paths handled at question level.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [
            new restore_path_element('confidence', $this->get_pathfor('/confidence')),
            new restore_path_element('qconf_answer', $this->get_pathfor('/qconf_answers/qconf_answer')),
        ];
    }

    /**
     * Restore the options of a question.
     *
     * @param array $data Backup data.
     */
    public function process_confidence($data) {
        global $DB;
        $questionid = $this->created_question_id();
        if (!$questionid || $DB->record_exists('qtype_confidence_options', ['questionid' => $questionid])) {
            return;
        }
        $given = array_filter((array)$data, fn($value) => $value !== null);
        $record = self::qtype()->build_options((object)(['id' => $questionid] + $given));
        $newid = $DB->insert_record('qtype_confidence_options', $record);
        $this->set_mapping(self::OPTIONS_MAPPING, (int)($data['id'] ?? 0), $newid);
    }

    /**
     * Restore one accepted answer.
     *
     * The options element comes first in the backup, so the answer mode is known here.
     *
     * @param array $data Backup data.
     */
    public function process_qconf_answer($data) {
        global $DB;
        $questionid = $this->created_question_id();
        $text = trim((string)($data['answer'] ?? ''));
        if (!$questionid || $text === '') {
            return;
        }
        $mode = (string)$DB->get_field('qtype_confidence_options', 'answermode', ['questionid' => $questionid]);
        $mode = in_array($mode, answer_evaluator::MODES, true) ? $mode : answer_evaluator::TEXT;
        $record = (object)[
            'questionid' => $questionid,
            'blankno' => $mode === answer_evaluator::MULTIBLANK && (int)($data['blankno'] ?? 1) === 2 ? 2 : 1,
            'answer' => self::qtype()->clean_answer($text, $mode),
            'answerformat' => FORMAT_MOODLE,
            'fraction' => max(0, min(1, (float)($data['fraction'] ?? 0))),
            'feedback' => (string)($data['feedback'] ?? ''),
            'feedbackformat' => (int)($data['feedbackformat'] ?? FORMAT_HTML),
            'sortorder' => max(0, (int)($data['sortorder'] ?? 0)),
        ];
        $newid = $DB->insert_record('qtype_confidence_answers', $record);
        $this->set_mapping(self::ANSWER_MAPPING, (int)$data['id'], $newid, true);
    }

    /**
     * Give default options to created questions whose backup had none, so they load without warnings.
     */
    public function after_execute_question() {
        global $DB;
        $sql = "SELECT q.id
                  FROM {backup_ids_temp} bi
                  JOIN {question} q ON q.id = bi.newitemid
             LEFT JOIN {qtype_confidence_options} o ON o.questionid = q.id
                 WHERE bi.backupid = :backupid AND bi.itemname = :itemname AND q.qtype = :qtype AND o.id IS NULL";
        $params = ['backupid' => $this->get_restoreid(), 'itemname' => 'question_created', 'qtype' => 'confidence'];
        foreach ($DB->get_fieldset_sql($sql, $params) as $questionid) {
            $DB->insert_record('qtype_confidence_options', self::qtype()->build_options((object)['id' => (int)$questionid]));
        }
    }

    /**
     * New id of the current question when this restore created it.
     *
     * @return int 0 when an existing question is reused, so its data must stay as it is.
     */
    private function created_question_id(): int {
        $created = $this->get_mappingid('question_created', $this->get_old_parentid('question'));
        return $created ? (int)$this->get_new_parentid('question') : 0;
    }

    /**
     * The question type, which cleans values the same way as form data.
     *
     * @return qtype_confidence
     */
    private static function qtype(): qtype_confidence {
        return question_bank::get_qtype('confidence');
    }

    /**
     * Texts whose links to the original course are rewritten.
     *
     * Links are encoded in every text of a backup, so plain-text fields are listed too.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [
            new restore_decode_content(
                'qtype_confidence_options',
                ['blanklabel1', 'blanklabel2', 'modelanswer'],
                self::OPTIONS_MAPPING
            ),
            new restore_decode_content('qtype_confidence_answers', ['answer', 'feedback'], self::ANSWER_MAPPING),
        ];
    }

    /**
     * Question data in the shape of {@see qtype_confidence::get_question_options()}, used to find
     * out whether the site already has the question.
     *
     * Early 4.5 releases have no parent method, hence no Override attribute here.
     *
     * @param array $backupdata Tags of the question element.
     * @return stdClass
     */
    public static function convert_backup_to_questiondata(array $backupdata): stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        $plugindata = $backupdata['plugin_qtype_confidence_question'] ?? [];
        if (empty($plugindata['confidence'])) {
            // The question had no options record; it is loaded with defaults in that case.
            $questiondata->options = self::qtype()->build_options((object)['id' => 0]);
        }
        $questiondata->options->answers = array_map(
            fn($answer) => (object)$answer,
            $plugindata['qconf_answers']['qconf_answer'] ?? []
        );
        return $questiondata;
    }

    /**
     * Fields that differ between a backup and the same question on the site.
     *
     * @return string[]
     */
    protected function define_excluded_identity_hash_fields(): array {
        return [
            '/options/answers/id',
            '/options/answers/questionid',
        ];
    }
}
