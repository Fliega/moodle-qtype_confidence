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
 * Admin settings of the confidence question type (site defaults for new questions).
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $menu = fn(string $prefix, array $values): array => array_combine(
        $values,
        array_map(fn(string $value): lang_string => new lang_string($prefix . $value, 'qtype_confidence'), $values)
    );

    $settings->add(new admin_setting_heading(
        'qtype_confidence/defaultsheading',
        new lang_string('settingsdefaults', 'qtype_confidence'),
        new lang_string('settingsdefaults_desc', 'qtype_confidence')
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_confidence/confidenceui',
        new lang_string('confidenceui', 'qtype_confidence'),
        new lang_string('confidenceui_desc', 'qtype_confidence'),
        \qtype_confidence\local\scale::TIERS3,
        $menu('confidenceui', \qtype_confidence\local\scale::ALL)
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_confidence/preset',
        new lang_string('preset', 'qtype_confidence'),
        new lang_string('preset_desc', 'qtype_confidence'),
        \qtype_confidence\local\payoff::GARDNER,
        $menu('preset', \qtype_confidence\local\payoff::PRESETS)
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_confidence/floormode',
        new lang_string('floormode', 'qtype_confidence'),
        new lang_string('floormode_desc', 'qtype_confidence'),
        \qtype_confidence\grading\scorer::FLOOR_ZERO,
        $menu('floormode', \qtype_confidence\grading\scorer::FLOORS)
    ));
    $settings->add(new admin_setting_configcheckbox(
        'qtype_confidence/requireconfidence',
        new lang_string('requireconfidence', 'qtype_confidence'),
        new lang_string('requireconfidence_desc', 'qtype_confidence'),
        1
    ));

    $settings->add(new admin_setting_heading(
        'qtype_confidence/reviewheading',
        new lang_string('settingsreview', 'qtype_confidence'),
        ''
    ));
    $settings->add(new admin_setting_configcheckbox(
        'qtype_confidence/showcoaching',
        new lang_string('showcoaching', 'qtype_confidence'),
        new lang_string('showcoaching_desc', 'qtype_confidence'),
        1
    ));
}
