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

namespace qtype_confidence\output;

use core\context;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use qtype_confidence\evaluator\calibration_helper;
use qtype_confidence\local\calibration_report;
use qtype_confidence\local\calibration_stats;

/**
 * Calibration report of a quiz for teachers.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calibration_view implements renderable, templatable {
    /** @var array<string, string> Bootstrap colour of each verdict. */
    private const VERDICT_TONES = [
        calibration_stats::OVERCONFIDENT => 'danger',
        calibration_stats::UNDERCONFIDENT => 'warning',
        calibration_stats::CALIBRATED => 'success',
    ];

    /** @var float Share of confident errors from which a question is pointed out on its own. */
    private const BLINDSPOT_ALERT = 0.25;

    /**
     * Creates the view.
     *
     * @param calibration_report $report Report.
     * @param context $context Context of the quiz, for formatting names.
     * @param string $quizselect Rendered quiz and group menus.
     * @param string $refreshbutton Rendered button that rebuilds the report.
     */
    public function __construct(
        /** @var calibration_report $report Report. */
        private readonly calibration_report $report,
        /** @var context $context Context of the quiz. */
        private readonly context $context,
        /** @var string $quizselect Rendered quiz and group menus. */
        private readonly string $quizselect,
        /** @var string $refreshbutton Rendered refresh button. */
        private readonly string $refreshbutton,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $total = $this->report->total;
        $groups = [];
        foreach (calibration_helper::ALL as $group) {
            $groups[] = [
                'key' => $group,
                'label' => get_string('calibration' . $group, 'qtype_confidence'),
                'description' => get_string('calibrationteacher' . $group, 'qtype_confidence'),
                'count' => $total->counts()[$group],
                'percent' => self::percent($total->share($group)),
                'tone' => calibration_helper::TONES[$group],
            ];
        }
        return [
            'quizselect' => $this->quizselect,
            'refreshbutton' => $this->refreshbutton,
            'attempts' => $this->report->attempts,
            'responses' => $total->count(),
            'hasresponses' => $total->count() > 0,
            'accuracy' => self::percent($total->mean_accuracy()),
            'confidence' => self::percent($total->mean_probability()),
            'verdict' => get_string('verdict' . $total->verdict(), 'qtype_confidence'),
            'verdicttone' => self::VERDICT_TONES[$total->verdict()],
            'recommendation' => $this->recommendation(),
            'groups' => $groups,
            'questions' => $this->questions(),
            'truncated' => $this->report->truncated,
            'truncatedmessage' => get_string('calibrationtruncated', 'qtype_confidence', calibration_report::MAX_RESPONSES),
            'built' => userdate($this->report->built, get_string('strftimedatetimeshort', 'langconfig')),
        ];
    }

    /**
     * Rows of the question table, questions with the most confident errors first.
     *
     * @return array
     */
    private function questions(): array {
        $questions = $this->report->questions;
        uasort($questions, fn(array $a, array $b): int =>
            [$b['stats']->share(calibration_helper::BLINDSPOT), $a['name']]
            <=> [$a['stats']->share(calibration_helper::BLINDSPOT), $b['name']]);
        $rows = [];
        foreach ($questions as $question) {
            /** @var calibration_stats $stats */
            $stats = $question['stats'];
            $row = [
                'name' => $this->name($question['name']),
                'responses' => $stats->count(),
                'accuracy' => self::percent($stats->mean_accuracy()),
                'confidence' => self::percent($stats->mean_probability()),
                'verdict' => get_string('verdict' . $stats->verdict(), 'qtype_confidence'),
                'verdicttone' => self::VERDICT_TONES[$stats->verdict()],
            ];
            foreach (calibration_helper::ALL as $group) {
                $row[$group] = $stats->counts()[$group];
            }
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * Plain-language advice on what to do next.
     *
     * @return string Empty without responses.
     */
    private function recommendation(): string {
        $total = $this->report->total;
        if (!$total->count()) {
            return '';
        }
        $verdict = $total->verdict();
        $group = $verdict === calibration_stats::UNDERCONFIDENT ? calibration_helper::HESITANT : calibration_helper::BLINDSPOT;
        $top = null;
        foreach ($this->report->questions as $question) {
            if ($top === null || $question['stats']->share($group) > $top['stats']->share($group)) {
                $top = $question;
            }
        }
        $a = ['name' => $this->name($top['name']), 'percent' => self::percent($top['stats']->share($group))];
        if ($verdict !== calibration_stats::CALIBRATED) {
            return get_string('recommend' . $verdict, 'qtype_confidence', $a);
        }
        return $top['stats']->share($group) >= self::BLINDSPOT_ALERT
            ? get_string('recommendblindspot', 'qtype_confidence', $a)
            : get_string('recommendcalibrated', 'qtype_confidence');
    }

    /**
     * Question name as plain text; the template escapes it.
     *
     * @param string $name Stored name.
     * @return string
     */
    private function name(string $name): string {
        return format_string($name, true, ['context' => $this->context, 'escape' => false]);
    }

    /**
     * Share as a whole percentage.
     *
     * @param float $share From 0 to 1.
     * @return string
     */
    private static function percent(float $share): string {
        return get_string('percents', 'moodle', (int)round($share * 100));
    }
}
