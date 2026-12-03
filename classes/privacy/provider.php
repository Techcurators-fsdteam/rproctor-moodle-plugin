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

namespace quizaccess_rproctor\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Privacy provider for quizaccess_rproctor.
 *
 * The plugin stores no personal data in Moodle (its table holds only per-quiz
 * settings). It sends the student's name and email to RProctor, an external
 * service, which this provider declares. Moodle's privacy compliance check
 * requires a request provider alongside the metadata provider; with nothing
 * stored locally, every export and delete is a no-op.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the personal data sent outside Moodle.
     *
     * @param collection $collection The collection to add metadata to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link('rproctor', [
            'fullname' => 'privacy:metadata:rproctor:fullname',
            'email' => 'privacy:metadata:rproctor:email',
        ], 'privacy:metadata:rproctor');
        return $collection;
    }

    /**
     * No user data is stored in Moodle, so no contexts hold any.
     *
     * @param int $userid The user to search.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    /**
     * No user data is stored in Moodle, so no users are added.
     *
     * @param userlist $userlist The userlist to add users to.
     */
    public static function get_users_in_context(userlist $userlist) {
    }

    /**
     * Nothing to export: no user data is stored in Moodle.
     *
     * @param approved_contextlist $contextlist The approved contexts to export.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
    }

    /**
     * Nothing to delete: no user data is stored in Moodle.
     *
     * @param \context $context The context to delete in.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
    }

    /**
     * Nothing to delete: no user data is stored in Moodle.
     *
     * @param approved_contextlist $contextlist The approved contexts to delete in.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
    }

    /**
     * Nothing to delete: no user data is stored in Moodle.
     *
     * @param approved_userlist $userlist The approved users to delete data for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
    }
}
