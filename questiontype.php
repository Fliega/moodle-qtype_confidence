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
 * Question type class of the confidence question type.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_confidence\evaluator\accepted_answer;
use qtype_confidence\evaluator\answer_evaluator;
use qtype_confidence\evaluator\calibration_helper;
use qtype_confidence\grading\scorer;
use qtype_confidence\local\payoff;
use qtype_confidence\local\scale;
use qtype_confidence\local\unit_config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/type/questiontypebase.php');
require_once($CFG->dirroot . '/question/type/confidence/question.php');

/**
 * The confidence question type: storage, loading, deletion, import and export.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_confidence extends question_type {
    /** @var string[] Option fields copied unchanged on export and import. */
    private const PLAIN_FIELDS = ['answermode', 'usecase', 'confidenceui', 'requireconfidence', 'gradingmethod',
        'floormode', 'payoffconfig', 'tolerance', 'unitconfig', 'blanklabel1', 'blanklabel2', 'modelanswer'];

    /** @var string[] Form fields remembered as defaults for the author's next question. */
    public const DEFAULT_FIELDS = ['answermode', 'confidenceui', 'requireconfidence', 'gradingmethod', 'floormode', 'preset'];

    #[\Override]
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        foreach (self::DEFAULT_FIELDS as $name) {
            if (isset($fromform->$name)) {
                $this->set_default_value($name, (string)$fromform->$name);
            }
        }
    }

    #[\Override]
    public function save_question_options($question) {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $options = $this->build_options($question);
        $options->id = $DB->get_field('qtype_confidence_options', 'id', ['questionid' => $question->id]);
        if ($options->id) {
            $DB->update_record('qtype_confidence_options', $options);
        } else {
            unset($options->id);
            $DB->insert_record('qtype_confidence_options', $options);
        }
        $this->save_answers($question, $options->answermode);
        $this->save_hints($question);
        $transaction->allow_commit();
        return true;
    }

    /**
     * Builds the options row from form or import data.
     *
     * Settings that the chosen answer mode does not use are stored empty. Restores use this too,
     * so that values from a backup are bounded like form data.
     *
     * @param stdClass $question Form or import data.
     * @return stdClass Row without id.
     */
    public function build_options(stdClass $question): stdClass {
        $pick = fn(string $field, array $allowed): string =>
            in_array($question->$field ?? null, $allowed, true) ? $question->$field : $allowed[0];
        $mode = $pick('answermode', answer_evaluator::MODES);
        $scale = new scale($question->confidenceui ?? null);
        $numerical = $mode === answer_evaluator::NUMERICAL;
        $multiblank = $mode === answer_evaluator::MULTIBLANK;
        $text = function (string $field, bool $used) use ($question): ?string {
            $value = trim((string)($question->$field ?? ''));
            return $used && $value !== '' ? $value : null;
        };
        return (object)[
            'questionid' => $question->id,
            'answermode' => $mode,
            'usecase' => empty($question->usecase) || $numerical ? 0 : 1,
            'confidenceui' => $scale->ui,
            'requireconfidence' => empty($question->requireconfidence) ? 0 : 1,
            'gradingmethod' => $pick('gradingmethod', scorer::METHODS),
            'floormode' => $pick('floormode', scorer::FLOORS),
            'payoffconfig' => $this->build_payoff($question, $scale->count_rows())->to_json(),
            'tolerance' => $numerical ? max(0, answer_evaluator::parse_number((string)($question->tolerance ?? '')) ?? 0) : 0,
            'unitconfig' => $numerical ? $this->build_units($question)->to_json() : null,
            'blanklabel1' => $text('blanklabel1', $multiblank),
            'blanklabel2' => $text('blanklabel2', $multiblank),
            'modelanswer' => $text('modelanswer', !$multiblank),
        ];
    }

    /**
     * Reads the payoff settings from form or import data.
     *
     * @param stdClass $question Form or import data.
     * @param int $rows Number of payoff rows of the confidence scale.
     * @return payoff
     */
    public function build_payoff(stdClass $question, int $rows): payoff {
        if (isset($question->payoffconfig)) {
            return payoff::from_json($question->payoffconfig, $rows);
        }
        $number = fn(mixed $raw): mixed => is_string($raw) ? unformat_float($raw, true) : $raw;
        $data = [
            'preset' => $question->preset ?? null,
            'min' => $number($question->briermin ?? null),
            'max' => $number($question->briermax ?? null),
            'doubtcredit' => !empty($question->doubtcredit),
            'normalise' => $question->normalise ?? true,
        ];
        if ($data['preset'] === payoff::CUSTOM) {
            $data['right'] = array_map($number, (array)($question->payoffright ?? []));
            $data['wrong'] = array_map($number, (array)($question->payoffwrong ?? []));
        }
        return payoff::from_array($data, $rows);
    }

    /**
     * Reads the unit settings from form or import data.
     *
     * @param stdClass $question Form or import data.
     * @return unit_config
     */
    public function build_units(stdClass $question): unit_config {
        if (isset($question->unitconfig)) {
            return unit_config::from_json($question->unitconfig);
        }
        $mode = in_array($question->unitmode ?? null, unit_config::MODES, true) ? $question->unitmode : unit_config::NONE;
        $units = $mode === unit_config::NONE ? [] : (unit_config::parse_text((string)($question->units ?? '')) ?? []);
        return new unit_config($mode, $units);
    }

    /**
     * Saves the accepted answers, reusing existing rows so that their ids stay stable.
     *
     * @param stdClass $question Form or import data with parallel arrays answer, blankno, fraction and feedback.
     * @param string $mode Answer mode.
     */
    protected function save_answers(stdClass $question, string $mode): void {
        global $DB;
        $old = $DB->get_records('qtype_confidence_answers', ['questionid' => $question->id], 'sortorder, id');
        $sortorder = 0;
        foreach ($question->answer ?? [] as $key => $text) {
            $text = trim((string)$text);
            if ($text === '') {
                continue;
            }
            $row = array_shift($old) ?? (object)['questionid' => $question->id, 'feedback' => ''];
            $row->answer = $this->clean_answer($text, $mode);
            $row->answerformat = FORMAT_MOODLE;
            $row->blankno = $mode === answer_evaluator::MULTIBLANK && (int)($question->blankno[$key] ?? 1) === 2 ? 2 : 1;
            $row->fraction = max(0, min(1, (float)($question->fraction[$key] ?? 0)));
            $row->sortorder = ++$sortorder;
            $row->id ??= $DB->insert_record('qtype_confidence_answers', $row);
            $feedback = ($question->feedback[$key] ?? []) + ['text' => '', 'format' => FORMAT_HTML];
            $row->feedback = $this->import_or_save_files(
                $feedback,
                $question->context,
                'qtype_confidence',
                'answerfeedback',
                $row->id
            );
            $row->feedbackformat = $feedback['format'];
            $DB->update_record('qtype_confidence_answers', $row);
        }
        foreach ($old as $row) {
            get_file_storage()->delete_area_files($question->context->id, 'qtype_confidence', 'answerfeedback', $row->id);
            $DB->delete_records('qtype_confidence_answers', ['id' => $row->id]);
        }
    }

    /**
     * Brings an accepted answer into its stored form.
     *
     * @param string $text Trimmed text.
     * @param string $mode Answer mode.
     * @return string
     */
    public function clean_answer(string $text, string $mode): string {
        if ($mode === answer_evaluator::NUMERICAL && $text !== '*') {
            $number = answer_evaluator::parse_number($text);
            return $number === null ? $text : (string)$number;
        }
        return $text;
    }

    #[\Override]
    public function get_question_options($question) {
        global $DB;
        parent::get_question_options($question);
        $options = $DB->get_record('qtype_confidence_options', ['questionid' => $question->id]);
        if (!$options) {
            // Keeps a damaged question visible, so that a teacher can open and repair it.
            debugging('Confidence question ' . $question->id . ' has no options, defaults are used.', DEBUG_DEVELOPER);
            $options = $this->build_options((object)['id' => $question->id]);
        }
        $question->options = $options;
        $question->options->answers = $DB->get_records(
            'qtype_confidence_answers',
            ['questionid' => $question->id],
            'sortorder, id'
        );
        return true;
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $options = $questiondata->options;
        $question->answermode = $options->answermode;
        $question->requireconfidence = (bool)$options->requireconfidence;
        $question->modelanswer = (string)$options->modelanswer;
        $question->units = unit_config::from_json($options->unitconfig);
        $question->scale = new scale($options->confidenceui);
        $question->answers = array_map(accepted_answer::from_record(...), array_values($options->answers));
        if ($question->answermode === answer_evaluator::MULTIBLANK) {
            foreach ([1, 2] as $blankno) {
                $question->blanklabels[$blankno] = (string)($options->{'blanklabel' . $blankno}
                    ?? get_string('blankdefault', 'qtype_confidence', $blankno));
            }
        }
        $question->evaluator = new answer_evaluator(
            $question->answermode,
            $question->answers,
            (bool)$options->usecase,
            (float)$options->tolerance,
            $question->units
        );
        $question->scorer = scorer::create(
            $options->gradingmethod,
            $question->scale,
            payoff::from_json($options->payoffconfig, $question->scale->count_rows()),
            $options->floormode
        );
    }

    #[\Override]
    public function delete_question($questionid, $contextid) {
        global $DB;
        // The parent removes the files first and needs the answer rows for that.
        $transaction = $DB->start_delegated_transaction();
        parent::delete_question($questionid, $contextid);
        $DB->delete_records('qtype_confidence_answers', ['questionid' => $questionid]);
        $DB->delete_records('qtype_confidence_options', ['questionid' => $questionid]);
        $transaction->allow_commit();
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        global $DB;
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
        foreach ($DB->get_fieldset('qtype_confidence_answers', 'id', ['questionid' => $questionid]) as $id) {
            get_file_storage()->delete_area_files($contextid, 'qtype_confidence', 'answerfeedback', $id);
        }
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        global $DB;
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
        foreach ($DB->get_fieldset('qtype_confidence_answers', 'id', ['questionid' => $questionid]) as $id) {
            get_file_storage()->move_area_files_to_new_context(
                $oldcontextid,
                $newcontextid,
                'qtype_confidence',
                'answerfeedback',
                $id
            );
        }
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    #[\Override]
    public function get_possible_responses($questiondata) {
        $parts = [];
        $blanks = $questiondata->options->answermode === answer_evaluator::MULTIBLANK ? [1, 2] : [1];
        foreach ($blanks as $blankno) {
            $parts[$blankno] = [0 => new question_possible_response(get_string('didnotmatchanyanswer', 'question'), 0)];
            foreach ($questiondata->options->answers as $answer) {
                if ((int)$answer->blankno === $blankno) {
                    $parts[$blankno][$answer->id] = new question_possible_response($answer->answer, (float)$answer->fraction);
                }
            }
            $parts[$blankno][''] = question_possible_response::no_response();
        }
        foreach (calibration_helper::ALL as $group) {
            $parts[qtype_confidence_question::CALIBRATION_PART][$group] = new question_possible_response(
                get_string('calibration' . $group, 'qtype_confidence'),
                calibration_helper::is_right($group) ? 1 : 0
            );
        }
        $parts[qtype_confidence_question::CALIBRATION_PART][''] = question_possible_response::no_response();
        return $parts;
    }

    #[\Override]
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $out = '';
        foreach (self::PLAIN_FIELDS as $field) {
            $value = $field === 'tolerance' ? (float)$question->options->tolerance : $question->options->$field;
            if ($value !== null) {
                $out .= "    <{$field}>" . $format->xml_escape((string)$value) . "</{$field}>\n";
            }
        }
        $fs = get_file_storage();
        foreach ($question->options->answers as $answer) {
            $files = $fs->get_area_files($question->contextid, 'qtype_confidence', 'answerfeedback', $answer->id);
            $out .= '    <answer fraction="' . 100 * $answer->fraction . '" blankno="' . $answer->blankno . '" '
                . $format->format($answer->answerformat) . ">\n";
            $out .= $format->writetext($answer->answer, 3);
            $out .= '      <feedback ' . $format->format($answer->feedbackformat) . ">\n";
            $out .= $format->writetext($answer->feedback, 4);
            $out .= $format->write_files($files);
            $out .= "      </feedback>\n    </answer>\n";
        }
        return $out;
    }

    #[\Override]
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== 'confidence') {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = 'confidence';
        foreach (self::PLAIN_FIELDS as $field) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#'], null);
        }
        $textformat = $format->get_format($question->questiontextformat);
        foreach ($format->getpath($data, ['#', 'answer'], []) as $key => $answer) {
            $question->answer[$key] = $format->getpath($answer, ['#', 'text', 0, '#'], '', true);
            $question->blankno[$key] = (int)$format->getpath($answer, ['@', 'blankno'], 1);
            $question->fraction[$key] = (float)$format->getpath($answer, ['@', 'fraction'], 0) / 100;
            $question->feedback[$key] = $format->import_text_with_files($answer, ['#', 'feedback', 0], '', $textformat);
        }
        $format->import_hints($question, $data, false, false, $textformat);
        return $question;
    }
}
