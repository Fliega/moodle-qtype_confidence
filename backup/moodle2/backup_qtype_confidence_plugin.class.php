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
 * Backup of confidence questions.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the options and the accepted answers of confidence questions to backups.
 *
 * Element names carry the plugin prefix because the question structure already has
 * "answers" and "answer" elements for core answers. Fields follow the column order of
 * install.xml, which the identity hash of restores relies on.
 *
 * @package    qtype_confidence
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_qtype_confidence_plugin extends backup_qtype_plugin {
    /**
     * Data attached to the question element.
     *
     * @return backup_plugin_element
     */
    protected function define_question_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../qtype', 'confidence');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $options = new backup_nested_element('confidence', ['id'], [
            'answermode', 'usecase', 'confidenceui', 'requireconfidence', 'gradingmethod', 'floormode', 'payoffconfig',
            'tolerance', 'unitconfig', 'blanklabel1', 'blanklabel2', 'modelanswer',
        ]);
        $answers = new backup_nested_element('qconf_answers');
        $answer = new backup_nested_element('qconf_answer', ['id'], [
            'blankno', 'answer', 'answerformat', 'fraction', 'feedback', 'feedbackformat', 'sortorder',
        ]);

        $wrapper->add_child($options);
        $wrapper->add_child($answers);
        $answers->add_child($answer);

        $parent = ['questionid' => backup::VAR_PARENTID];
        $options->set_source_table('qtype_confidence_options', $parent);
        $answer->set_source_table('qtype_confidence_answers', $parent, 'sortorder ASC, id ASC');

        return $plugin;
    }

    /**
     * File areas of the question type and the mapping of their item ids.
     *
     * Hint files belong to the question component and are handled by core.
     *
     * @return array<string, string>
     */
    public static function get_qtype_fileareas() {
        return ['answerfeedback' => 'qtype_confidence_answers'];
    }
}
