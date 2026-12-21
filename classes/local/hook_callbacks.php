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

use context_course;
use core\hook\navigation\secondary_extend;
use moodle_url;
use navigation_node;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Key of the navigation node. */
    public const NODE_KEY = 'qtype_confidence_calibration';

    /**
     * Adds "Confidence calibration" to the course navigation of teachers whose course has confidence quizzes.
     *
     * @param secondary_extend $hook Hook.
     */
    public static function add_calibration_link(secondary_extend $hook): void {
        global $PAGE;
        $course = $PAGE->course;
        if (empty($course->id) || (int)$course->id === SITEID || $PAGE->context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        if (!has_capability('mod/quiz:viewreports', context_course::instance($course->id))) {
            return;
        }
        if (!calibration_report::quizzes_in_course((int)$course->id)) {
            return;
        }
        $hook->get_secondaryview()->add(
            get_string('calibrationreport', 'qtype_confidence'),
            new moodle_url('/question/type/confidence/analytics.php', ['id' => $course->id]),
            navigation_node::TYPE_CUSTOM,
            null,
            self::NODE_KEY
        );
    }
}
