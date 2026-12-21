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

/**
 * Brings tables left by earlier development builds in line with install.xml.
 *
 * A table that lacks fields of the current schema is renamed to qtype_confidence_old_<table>,
 * the table is created again from install.xml and the rows are copied across, so no data is lost.
 * The renamed copy stays until the plugin is uninstalled, for checking. Missing tables are created.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class schema_reconciler {
    /** @var string Prefix of the renamed copies of old tables. */
    public const LEGACY_PREFIX = 'qtype_confidence_old_';

    /** @var string Prefix of the plugin's tables. */
    private const PREFIX = 'qtype_confidence_';

    /** @var string Path of install.xml below the Moodle directory. */
    private const INSTALL_XML = '/question/type/confidence/db/install.xml';

    /**
     * Check every table of install.xml and repair those that differ.
     *
     * @return string[] Notices for the administrator, one per repaired table.
     */
    public static function reconcile(): array {
        global $DB;
        $dbman = $DB->get_manager();
        $file = self::install_file();
        $notices = [];
        foreach ($file->getStructure()->getTables() as $table) {
            $name = $table->getName();
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(self::install_xml_path(), $name);
                $notices[] = get_string('upgradetablecreated', 'qtype_confidence', $name);
                continue;
            }
            $missing = self::missing_fields($table);
            if (!$missing) {
                continue;
            }
            $notices[] = self::rebuild($table, $missing);
        }
        return $notices;
    }

    /**
     * Names of the renamed copies of old tables that exist.
     *
     * @return string[]
     */
    public static function legacy_tables(): array {
        global $DB;
        $tables = [];
        foreach ($DB->get_tables(false) as $name) {
            if (str_starts_with($name, self::LEGACY_PREFIX)) {
                $tables[] = $name;
            }
        }
        return $tables;
    }

    /**
     * Name of the renamed copy of a table.
     *
     * @param string $name Table name.
     * @return string At most 53 characters.
     */
    public static function legacy_name(string $name): string {
        $suffix = str_starts_with($name, self::PREFIX) ? substr($name, strlen(self::PREFIX)) : $name;
        return substr(self::LEGACY_PREFIX . $suffix, 0, \xmldb_table::NAME_MAX_LENGTH);
    }

    /**
     * Fields of install.xml that the installed table lacks.
     *
     * @param \xmldb_table $table Table from install.xml.
     * @return string[] Field names.
     */
    private static function missing_fields(\xmldb_table $table): array {
        global $DB;
        $columns = $DB->get_columns($table->getName(), false);
        $missing = [];
        foreach ($table->getFields() as $field) {
            if (!isset($columns[$field->getName()])) {
                $missing[] = $field->getName();
            }
        }
        return $missing;
    }

    /**
     * Rebuild one table and copy its rows.
     *
     * When a renamed copy already exists from an earlier repair, the missing fields are added in
     * place instead, so that copy is never overwritten.
     *
     * @param \xmldb_table $table Table from install.xml.
     * @param string[] $missing Fields the installed table lacks.
     * @return string Notice for the administrator.
     */
    private static function rebuild(\xmldb_table $table, array $missing): string {
        global $DB;
        $dbman = $DB->get_manager();
        $name = $table->getName();
        $legacy = self::legacy_name($name);

        if ($dbman->table_exists($legacy)) {
            foreach ($table->getFields() as $field) {
                if (in_array($field->getName(), $missing, true)) {
                    $dbman->add_field(new \xmldb_table($name), self::addable_field($field));
                }
            }
            return get_string('upgradefieldsadded', 'qtype_confidence', (object)[
                'table' => $name,
                'fields' => implode(', ', $missing),
            ]);
        }

        $dbman->rename_table(new \xmldb_table($name), $legacy);
        $dbman->install_one_table_from_xmldb_file(self::install_xml_path(), $name);
        $copied = self::copy_rows($table, $legacy, $missing);
        return get_string('upgradetablerebuilt', 'qtype_confidence', (object)[
            'table' => $name,
            'legacy' => $legacy,
            'rows' => $copied,
            'fields' => implode(', ', $missing),
        ]);
    }

    /**
     * Copy rows from the renamed copy into the new table, keeping ids.
     *
     * @param \xmldb_table $table Table from install.xml.
     * @param string $legacy Name of the renamed copy.
     * @param string[] $missing Fields the copy lacks.
     * @return int Rows copied.
     */
    private static function copy_rows(\xmldb_table $table, string $legacy, array $missing): int {
        global $DB;
        $name = $table->getName();
        $columns = [];
        $values = [];
        foreach ($table->getFields() as $field) {
            $fieldname = $field->getName();
            if (!in_array($fieldname, $missing, true)) {
                $columns[] = $fieldname;
                $values[] = $fieldname;
            } else if ($field->getNotNull() && $field->getDefault() === null) {
                // Required fields without a default need a value; empty text or zero matches install.xml.
                $columns[] = $fieldname;
                $values[] = self::is_text_field($field) ? "''" : '0';
            }
        }
        $DB->execute('INSERT INTO {' . $name . '} (' . implode(', ', $columns) . ') SELECT ' .
            implode(', ', $values) . ' FROM {' . $legacy . '}');
        $DB->get_manager()->reset_sequence($name);
        return $DB->count_records($name);
    }

    /**
     * Copy of a field that can be added to a table with rows.
     *
     * @param \xmldb_field $field Field from install.xml.
     * @return \xmldb_field
     */
    private static function addable_field(\xmldb_field $field): \xmldb_field {
        $copy = new \xmldb_field($field->getName());
        $copy->set_attributes(
            $field->getType(),
            $field->getLength(),
            null,
            $field->getNotNull() && $field->getDefault() !== null ? XMLDB_NOTNULL : null,
            false,
            $field->getDefault(),
            null
        );
        $copy->setDecimals($field->getDecimals());
        return $copy;
    }

    /**
     * Whether a field holds text.
     *
     * @param \xmldb_field $field Field.
     * @return bool
     */
    private static function is_text_field(\xmldb_field $field): bool {
        return in_array($field->getType(), [XMLDB_TYPE_CHAR, XMLDB_TYPE_TEXT], true);
    }

    /**
     * Full path of install.xml.
     *
     * @return string
     */
    private static function install_xml_path(): string {
        global $CFG;
        return $CFG->dirroot . self::INSTALL_XML;
    }

    /**
     * Load install.xml.
     *
     * @return \xmldb_file
     * @throws \moodle_exception When the file cannot be read.
     */
    private static function install_file(): \xmldb_file {
        $file = new \xmldb_file(self::install_xml_path());
        if (!$file->fileExists() || !$file->loadXMLStructure() || !$file->isLoaded()) {
            throw new \moodle_exception('ddlxmlfileerror', 'error', '', 'question/type/confidence/db/install.xml');
        }
        return $file;
    }
}
