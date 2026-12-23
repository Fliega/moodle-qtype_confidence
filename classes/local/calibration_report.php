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

namespace qtype_confidence\local;

use cache;
use cm_info;
use context_module;
use moodle_recordset;
use question_bank;

/**
 * Calibration of all confidence questions in a quiz, built from finished attempts and kept in the cache.
 *
 * Only the response data of the last step that holds an answer is read, so a report costs one query
 * no matter how many attempts there are. The cache entry is rebuilt when the attempts change.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calibration_report {
    /** @var int Most responses read for one report. */
    public const MAX_RESPONSES = 20000;

    /** @var string[] Response variables of the question type. */
    private const FIELDS = ['answer', 'answer2', 'confidence'];

    /** @var int Finished attempts at the quiz, previews excluded. */
    public int $attempts = 0;

    /** @var calibration_stats Totals over all questions. */
    public calibration_stats $total;

    /** @var array<int, array{name: string, stats: calibration_stats}> Totals per question version. */
    public array $questions = [];

    /** @var bool Whether responses were left out because of {@see MAX_RESPONSES}. */
    public bool $truncated = false;

    /** @var int When the report was built. */
    public int $built = 0;

    /**
     * Creates an empty report.
     */
    private function __construct() {
        $this->total = new calibration_stats();
    }

    /**
     * Group whose attempts the current user may see, chosen as in the reports of the quiz.
     *
     * @param cm_info $cm Quiz.
     * @return int|null Group id, 0 for everybody, null when separate groups leave the user nothing to see.
     */
    public static function visible_group(cm_info $cm): ?int {
        $groupid = (int)groups_get_activity_group($cm, true);
        if (
            !$groupid && (int)groups_get_activity_groupmode($cm) === SEPARATEGROUPS
            && !has_capability('moodle/site:accessallgroups', context_module::instance($cm->id))
        ) {
            return null;
        }
        return $groupid;
    }

    /**
     * Report of a quiz, from the cache when the attempts have not changed.
     *
     * @param int $quizid Quiz id.
     * @param int $limit Most responses to read.
     * @param int $groupid Only attempts of the members of this group, 0 for everybody.
     * @return self
     */
    public static function for_quiz(int $quizid, int $limit = self::MAX_RESPONSES, int $groupid = 0): self {
        $cache = cache::make('qtype_confidence', 'calibration');
        $key = self::cache_key($quizid, $groupid);
        $signature = self::signature($quizid, $groupid) . '/' . $limit;
        $cached = $cache->get($key);
        if (is_array($cached) && ($cached['signature'] ?? null) === $signature) {
            return self::from_array($cached);
        }
        $report = self::build($quizid, $limit, $groupid);
        $cache->set($key, ['signature' => $signature] + $report->to_array());
        return $report;
    }

    /**
     * Drops the cached report of a quiz.
     *
     * @param int $quizid Quiz id.
     * @param int $groupid Group of the report, 0 for everybody.
     */
    public static function purge(int $quizid, int $groupid = 0): void {
        cache::make('qtype_confidence', 'calibration')->delete(self::cache_key($quizid, $groupid));
    }

    /**
     * Cache key of a report.
     *
     * @param int $quizid Quiz id.
     * @param int $groupid Group id, 0 for everybody.
     * @return string
     */
    private static function cache_key(int $quizid, int $groupid): string {
        return $quizid . '_' . $groupid;
    }

    /**
     * Condition for the finished attempts of a quiz, previews excluded.
     *
     * @param int $quizid Quiz id.
     * @param int $groupid Group id, 0 for everybody.
     * @return array SQL for the table alias quiza and its parameters.
     */
    private static function attempts_where(int $quizid, int $groupid): array {
        $where = 'quiza.quiz = :quizid AND quiza.preview = 0 AND quiza.state = :state';
        $params = ['quizid' => $quizid, 'state' => 'finished'];
        if ($groupid) {
            $where .= ' AND EXISTS (SELECT 1 FROM {groups_members} gm WHERE gm.userid = quiza.userid AND gm.groupid = :groupid)';
            $params['groupid'] = $groupid;
        }
        return [$where, $params];
    }

    /**
     * Ids of the quizzes of a course that contain confidence questions, random questions excluded.
     *
     * @param int $courseid Course id.
     * @return int[]
     */
    public static function quizzes_in_course(int $courseid): array {
        global $DB;
        $sql = "SELECT DISTINCT qs.quizid
                  FROM {quiz} qz
                  JOIN {quiz_slots} qs ON qs.quizid = qz.id
                  JOIN {question_references} qr ON qr.itemid = qs.id
                       AND qr.component = :component AND qr.questionarea = :area
                  JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
                  JOIN {question} q ON q.id = qv.questionid
                 WHERE qz.course = :courseid AND q.qtype = :qtype";
        $params = ['component' => 'mod_quiz', 'area' => 'slot', 'courseid' => $courseid, 'qtype' => 'confidence'];
        return array_map('intval', $DB->get_fieldset_sql($sql, $params));
    }

    /**
     * Cheap fingerprint of the finished attempts of a quiz.
     *
     * The sum of the ids changes when a group swaps one member for another.
     *
     * @param int $quizid Quiz id.
     * @param int $groupid Group id, 0 for everybody.
     * @return string
     */
    private static function signature(int $quizid, int $groupid): string {
        global $DB;
        [$where, $params] = self::attempts_where($quizid, $groupid);
        $row = $DB->get_record_sql(
            "SELECT COUNT(1) AS attempts, MAX(quiza.timemodified) AS lastchange, SUM(quiza.id) AS idsum
               FROM {quiz_attempts} quiza
              WHERE $where",
            $params
        );
        return (int)$row->attempts . '/' . (int)$row->lastchange . '/' . (int)$row->idsum;
    }

    /**
     * Reads the responses and adds them up.
     *
     * @param int $quizid Quiz id.
     * @param int $limit Most responses to read.
     * @param int $groupid Group id, 0 for everybody.
     * @return self
     */
    private static function build(int $quizid, int $limit, int $groupid): self {
        global $DB;
        $report = new self();
        $report->built = time();
        [$where, $params] = self::attempts_where($quizid, $groupid);
        $report->attempts = $DB->count_records_sql("SELECT COUNT(1) FROM {quiz_attempts} quiza WHERE $where", $params);

        [$fields, $fieldparams] = $DB->get_in_or_equal(self::FIELDS, SQL_PARAMS_NAMED, 'field');
        [$subfields, $subfieldparams] = $DB->get_in_or_equal(self::FIELDS, SQL_PARAMS_NAMED, 'subfield');
        // The last step that holds an answer has all of it, because the whole response is saved each time.
        $sql = "SELECT d.id, qa.id AS questionattemptid, qa.questionid, d.name, d.value
                  FROM {quiz_attempts} quiza
                  JOIN {question_attempts} qa ON qa.questionusageid = quiza.uniqueid
                  JOIN {question} q ON q.id = qa.questionid
                  JOIN {question_attempt_steps} s ON s.questionattemptid = qa.id
                  JOIN {question_attempt_step_data} d ON d.attemptstepid = s.id
                 WHERE $where AND q.qtype = :qtype
                       AND d.name $fields
                       AND s.sequencenumber = (
                           SELECT MAX(s2.sequencenumber)
                             FROM {question_attempt_steps} s2
                             JOIN {question_attempt_step_data} d2 ON d2.attemptstepid = s2.id
                            WHERE s2.questionattemptid = qa.id AND d2.name $subfields)
              ORDER BY qa.id";
        $params += ['qtype' => 'confidence'] + $fieldparams + $subfieldparams;
        $rows = $DB->get_recordset_sql($sql, $params);
        $report->add_rows($rows, $limit);
        $rows->close();
        return $report;
    }

    /**
     * Groups the rows by question attempt and adds each response.
     *
     * @param moodle_recordset $rows Rows ordered by question attempt.
     * @param int $limit Most responses to add.
     */
    private function add_rows(moodle_recordset $rows, int $limit): void {
        $current = null;
        $response = [];
        $questionid = 0;
        foreach ($rows as $row) {
            if ($current !== (int)$row->questionattemptid) {
                if ($current !== null && !$this->add_within_limit($questionid, $response, $limit)) {
                    return;
                }
                $current = (int)$row->questionattemptid;
                $questionid = (int)$row->questionid;
                $response = [];
            }
            $response[$row->name] = (string)$row->value;
        }
        if ($current !== null) {
            $this->add_within_limit($questionid, $response, $limit);
        }
    }

    /**
     * Adds a response unless the limit is reached.
     *
     * @param int $questionid Question id.
     * @param array $response Response data.
     * @param int $limit Most responses to add.
     * @return bool False when the limit was reached.
     */
    private function add_within_limit(int $questionid, array $response, int $limit): bool {
        if ($this->total->count() >= $limit) {
            $this->truncated = true;
            return false;
        }
        $this->add_response($questionid, $response);
        return true;
    }

    /**
     * Adds one response to the totals of the quiz and of its question.
     *
     * @param int $questionid Question id.
     * @param array $response Response data.
     */
    private function add_response(int $questionid, array $response): void {
        try {
            /** @var \qtype_confidence_question $question */
            $question = question_bank::load_question($questionid);
        } catch (\dml_missing_record_exception $e) {
            return;
        }
        if (!$question->is_gradable_response($response)) {
            return;
        }
        $accuracy = $question->evaluate($response)->accuracy;
        $probability = $question->scale->probability($question->get_effective_confidence($response));
        $this->questions[$questionid] ??= ['name' => (string)$question->name, 'stats' => new calibration_stats()];
        $this->questions[$questionid]['stats']->add($accuracy, $probability);
        $this->total->add($accuracy, $probability);
    }

    /**
     * Plain array for the cache.
     *
     * @return array
     */
    private function to_array(): array {
        $questions = [];
        foreach ($this->questions as $id => $question) {
            $questions[$id] = ['name' => $question['name'], 'stats' => $question['stats']->to_array()];
        }
        return [
            'attempts' => $this->attempts,
            'total' => $this->total->to_array(),
            'questions' => $questions,
            'truncated' => $this->truncated,
            'built' => $this->built,
        ];
    }

    /**
     * Restores a report from {@see to_array()}.
     *
     * @param array $data Cached data.
     * @return self
     */
    private static function from_array(array $data): self {
        $report = new self();
        $report->attempts = (int)$data['attempts'];
        $report->total = calibration_stats::from_array($data['total']);
        foreach ($data['questions'] as $id => $question) {
            $report->questions[(int)$id] = [
                'name' => (string)$question['name'],
                'stats' => calibration_stats::from_array($question['stats']),
            ];
        }
        $report->truncated = (bool)$data['truncated'];
        $report->built = (int)$data['built'];
        return $report;
    }
}
