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
use core_privacy\local\request\userlist;

/**
 * Privacy provider tests for quizaccess_rproctor.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_rproctor\privacy\provider
 */
final class privacy_provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The external location (RProctor) and the fields sent to it are declared.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('quizaccess_rproctor'));
        $items = $collection->get_collection();
        $this->assertCount(1, $items);
        $this->assertSame('rproctor', $items[0]->get_name());
        $this->assertArrayHasKey('email', $items[0]->get_privacy_fields());
        $this->assertArrayHasKey('fullname', $items[0]->get_privacy_fields());
    }

    /**
     * No user data is stored in Moodle.
     */
    public function test_no_local_user_data(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($user->id)->get_contextids());

        $userlist = new userlist(\context_system::instance(), 'quizaccess_rproctor');
        provider::get_users_in_context($userlist);
        $this->assertCount(0, $userlist);
    }
}
