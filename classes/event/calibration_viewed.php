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

namespace qtype_confidence\event;

/**
 * A teacher viewed the confidence calibration of a quiz.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class calibration_viewed extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'quiz';
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventcalibrationviewed', 'qtype_confidence');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' viewed the confidence calibration of the quiz with course module id "
            . "'$this->contextinstanceid'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/question/type/confidence/analytics.php', [
            'id' => $this->courseid,
            'cmid' => $this->contextinstanceid,
        ]);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel !== CONTEXT_MODULE) {
            throw new \coding_exception('The context must be a quiz module context.');
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'quiz', 'restore' => 'quiz'];
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
