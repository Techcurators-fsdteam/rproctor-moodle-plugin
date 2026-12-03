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
 * RProctor quiz access rule.
 *
 * When enabled on a quiz, a student can only start or continue an attempt while
 * they have a live RProctor session for the quiz's RProctor exam. Students
 * without one see a button that opens RProctor with their Moodle name and
 * email pre-filled; after RProctor's checks, RProctor opens this quiz.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;
use quizaccess_rproctor\client;

/**
 * Quiz access rule requiring a live RProctor proctoring session.
 */
class quizaccess_rproctor extends access_rule_base {
    /** How long a confirmed "live" answer is trusted before RProctor is asked again (seconds). */
    public const LIVE_CACHE_SECONDS = 60;

    /**
     * Return an instance of this rule if RProctor is enabled for the quiz.
     *
     * @param quiz_settings $quizobj Information about the quiz.
     * @param int $timenow The time now.
     * @param bool $canignoretimelimits Whether the user may ignore time limits.
     * @return self|null
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        $quiz = $quizobj->get_quiz();
        if (empty($quiz->rproctor_enabled) || empty($quiz->rproctor_examcode)) {
            return null;
        }
        return new self($quizobj, $timenow);
    }

    /**
     * Block starting or continuing an attempt until RProctor confirms a live session.
     *
     * @return string|false A message explaining why access is blocked, or false to allow.
     */
    public function prevent_access() {
        global $USER, $SESSION;

        // Teachers previewing the quiz are never blocked by proctoring.
        if ($this->quizobj->is_preview_user()) {
            return false;
        }

        $examcode = (string) $this->quiz->rproctor_examcode;
        if (trim((string) $USER->email) === '') {
            // RProctor matches the session to the student by email; without one it never can.
            return get_string('noemail', 'quizaccess_rproctor');
        }

        // Keyed by exam code too, so changing a quiz's code drops any cached "live" answer.
        $cachekey = 'quizaccess_rproctor_live_' . $this->quiz->id . '_' . md5($examcode);
        if (!empty($SESSION->{$cachekey}) && $SESSION->{$cachekey} > time() - self::LIVE_CACHE_SECONDS) {
            return false;
        }

        $result = client::check_live($examcode, (string) $USER->email);
        if ($result['outcome'] === client::LIVE) {
            $SESSION->{$cachekey} = time();
            return false;
        }
        unset($SESSION->{$cachekey});

        return $this->blocked_message($result, $examcode);
    }

    /**
     * Build the message and action shown to a student who is not yet allowed in.
     *
     * @param array $result Outcome from client::check_live().
     * @param string $examcode RProctor exam code.
     * @return string HTML.
     */
    protected function blocked_message(array $result, string $examcode): string {
        global $USER;

        switch ($result['outcome']) {
            case client::NOT_CONFIGURED:
                return get_string('notconfigured', 'quizaccess_rproctor');
            case client::KEY_REJECTED:
                return get_string('keyrejected', 'quizaccess_rproctor');
            case client::EXAM_NOT_FOUND:
                return get_string('examnotfound', 'quizaccess_rproctor');
            case client::UNAVAILABLE:
                return get_string('unavailable', 'quizaccess_rproctor');
        }

        $ended = in_array($result['status'], ['completed', 'terminated', 'auto_terminated', 'expired', 'flagged'], true);
        $message = get_string($ended ? 'sessionended' : 'startsessionfirst', 'quizaccess_rproctor');
        $button = html_writer::link(
            client::start_url($examcode, fullname($USER), (string) $USER->email),
            get_string('startsession', 'quizaccess_rproctor'),
            ['class' => 'btn btn-primary mt-2']
        );
        return $message . html_writer::div($button);
    }

    /**
     * Shown on the quiz's info page.
     *
     * @return string
     */
    public function description() {
        return get_string('requiresrproctor', 'quizaccess_rproctor');
    }

    /**
     * Add the RProctor settings to the quiz settings form.
     *
     * @param mod_quiz_mod_form $quizform The quiz settings form.
     * @param MoodleQuickForm $mform The wrapped MoodleQuickForm.
     */
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        $mform->addElement('selectyesno', 'rproctor_enabled', get_string('enabled', 'quizaccess_rproctor'));
        $mform->addHelpButton('rproctor_enabled', 'enabled', 'quizaccess_rproctor');
        $mform->setDefault('rproctor_enabled', 0);

        $mform->addElement('text', 'rproctor_examcode', get_string('examcode', 'quizaccess_rproctor'), ['size' => 20]);
        $mform->setType('rproctor_examcode', PARAM_ALPHANUMEXT);
        $mform->addHelpButton('rproctor_examcode', 'examcode', 'quizaccess_rproctor');
        $mform->hideIf('rproctor_examcode', 'rproctor_enabled', 'eq', 0);
    }

    /**
     * Require an exam code when RProctor is enabled.
     *
     * @param array $errors Errors found so far.
     * @param array $data Submitted form data.
     * @param array $files Uploaded files.
     * @param mod_quiz_mod_form $quizform The form.
     * @return array Updated errors.
     */
    public static function validate_settings_form_fields(array $errors, array $data, $files, mod_quiz_mod_form $quizform) {
        if (!empty($data['rproctor_enabled'])) {
            $code = trim((string) ($data['rproctor_examcode'] ?? ''));
            if (!preg_match('/^[A-Za-z0-9_-]{3,64}$/', $code)) {
                $errors['rproctor_examcode'] = get_string('examcodeinvalid', 'quizaccess_rproctor');
            }
        }
        return $errors;
    }

    /**
     * Save the settings for a quiz.
     *
     * @param stdClass $quiz Quiz settings, including the form data.
     */
    public static function save_settings($quiz) {
        global $DB;
        if (!property_exists($quiz, 'rproctor_enabled')) {
            // Saved without the settings form (web service, generator, bulk tools): leave settings alone.
            return;
        }
        $enabled = empty($quiz->rproctor_enabled) ? 0 : 1;
        $code = $enabled ? trim((string) ($quiz->rproctor_examcode ?? '')) : null;
        $existing = $DB->get_record('quizaccess_rproctor', ['quizid' => $quiz->id]);

        if (!$enabled) {
            if ($existing) {
                $DB->delete_records('quizaccess_rproctor', ['quizid' => $quiz->id]);
            }
            return;
        }
        if ($existing) {
            $existing->enabled = 1;
            $existing->examcode = $code;
            $DB->update_record('quizaccess_rproctor', $existing);
        } else {
            $DB->insert_record('quizaccess_rproctor', (object) [
                'quizid' => $quiz->id,
                'enabled' => 1,
                'examcode' => $code,
            ]);
        }
    }

    /**
     * Delete the settings when a quiz is deleted.
     *
     * @param stdClass $quiz The quiz being deleted.
     */
    public static function delete_settings($quiz) {
        global $DB;
        $DB->delete_records('quizaccess_rproctor', ['quizid' => $quiz->id]);
    }

    /**
     * Load this rule's settings alongside the quiz record.
     *
     * @param int $quizid The quiz id.
     * @return array [selects, joins, params]
     */
    public static function get_settings_sql($quizid) {
        return [
            'rproctor.enabled AS rproctor_enabled, rproctor.examcode AS rproctor_examcode',
            'LEFT JOIN {quizaccess_rproctor} rproctor ON rproctor.quizid = quiz.id',
            [],
        ];
    }
}
