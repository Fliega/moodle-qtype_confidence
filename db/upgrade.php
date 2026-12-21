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
 * Upgrade steps of the confidence question type.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_confidence\local\schema_reconciler;

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion Version installed before this upgrade.
 * @return bool
 */
function xmldb_qtype_confidence_upgrade($oldversion) {
    global $OUTPUT;

    if ($oldversion < 2026122101) {
        // Repair tables left by development builds so they match install.xml, keeping their rows.
        foreach (schema_reconciler::reconcile() as $notice) {
            if (CLI_SCRIPT) {
                mtrace($notice);
            } else {
                echo $OUTPUT->notification($notice, \core\output\notification::NOTIFY_WARNING);
            }
        }
        upgrade_plugin_savepoint(true, 2026122101, 'qtype', 'confidence');
    }

    return true;
}
