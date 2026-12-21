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
 * Clean up when the confidence question type is uninstalled.
 *
 * Tables from install.xml are dropped by Moodle. This removes what install.xml does not know:
 * renamed copies of old tables and the defaults teachers saved as user preferences.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_confidence\local\schema_reconciler;

/**
 * Remove data that install.xml does not cover.
 *
 * @return bool
 */
function xmldb_qtype_confidence_uninstall() {
    global $DB;
    $dbman = $DB->get_manager();
    foreach (schema_reconciler::legacy_tables() as $name) {
        $dbman->drop_table(new xmldb_table($name));
    }
    $DB->delete_records_select(
        'user_preferences',
        $DB->sql_like('name', ':prefix'),
        ['prefix' => $DB->sql_like_escape('qtype_confidence_') . '%']
    );
    return true;
}
