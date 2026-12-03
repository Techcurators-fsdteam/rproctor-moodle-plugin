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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Restores each quiz's RProctor settings.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quizaccess_rproctor_subplugin extends restore_mod_quiz_access_subplugin {
    /**
     * Paths to restore.
     *
     * @return restore_path_element[]
     */
    protected function define_quiz_subplugin_structure() {
        $paths = [];
        $paths[] = new restore_path_element('quizaccess_rproctor', $this->get_pathfor('/quizaccess_rproctor'));
        return $paths;
    }

    /**
     * Insert the restored settings for the new quiz.
     *
     * @param array $data The backed-up settings.
     */
    public function process_quizaccess_rproctor($data) {
        global $DB;
        $data = (object) $data;
        $data->quizid = $this->get_new_parentid('quiz');
        unset($data->id);
        if (!$DB->record_exists('quizaccess_rproctor', ['quizid' => $data->quizid])) {
            $DB->insert_record('quizaccess_rproctor', $data);
        }
    }
}
