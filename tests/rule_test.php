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

namespace quizaccess_rproctor;

use mod_quiz\quiz_settings;
use quizaccess_rproctor;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/rproctor/rule.php');

/**
 * Tests for the RProctor quiz access rule's settings lifecycle.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_rproctor
 */
final class rule_test extends \advanced_testcase {
    /**
     * Create a quiz in a new course.
     *
     * @return \stdClass The quiz record.
     */
    private function create_quiz(): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        return $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
    }

    /**
     * The rule only applies to quizzes with RProctor enabled and an exam code.
     */
    public function test_make_only_when_enabled(): void {
        $this->resetAfterTest();
        $quiz = $this->create_quiz();
        $this->assertNull(quizaccess_rproctor::make(quiz_settings::create($quiz->id), time(), false));

        $quiz->rproctor_enabled = 1;
        $quiz->rproctor_examcode = 'ABC123';
        quizaccess_rproctor::save_settings($quiz);
        $rule = quizaccess_rproctor::make(quiz_settings::create($quiz->id), time(), false);
        $this->assertInstanceOf(quizaccess_rproctor::class, $rule);
        $this->assertNotEmpty($rule->description());
    }

    /**
     * Saving updates in place, disabling removes the row, and deleting the quiz cleans up.
     */
    public function test_save_update_disable_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $quiz = $this->create_quiz();

        $quiz->rproctor_enabled = 1;
        $quiz->rproctor_examcode = ' ABC123 ';
        quizaccess_rproctor::save_settings($quiz);
        $this->assertSame('ABC123', $DB->get_field('quizaccess_rproctor', 'examcode', ['quizid' => $quiz->id]));

        $quiz->rproctor_examcode = 'XYZ789';
        quizaccess_rproctor::save_settings($quiz);
        $this->assertEquals(1, $DB->count_records('quizaccess_rproctor', ['quizid' => $quiz->id]));
        $this->assertSame('XYZ789', $DB->get_field('quizaccess_rproctor', 'examcode', ['quizid' => $quiz->id]));

        $quiz->rproctor_enabled = 0;
        quizaccess_rproctor::save_settings($quiz);
        $this->assertFalse($DB->record_exists('quizaccess_rproctor', ['quizid' => $quiz->id]));

        $quiz->rproctor_enabled = 1;
        quizaccess_rproctor::save_settings($quiz);
        quizaccess_rproctor::delete_settings($quiz);
        $this->assertFalse($DB->record_exists('quizaccess_rproctor', ['quizid' => $quiz->id]));
    }

    /**
     * Saving a quiz without the settings form leaves the RProctor settings untouched.
     */
    public function test_save_without_form_fields_keeps_settings(): void {
        global $DB;
        $this->resetAfterTest();
        $quiz = $this->create_quiz();
        $quiz->rproctor_enabled = 1;
        $quiz->rproctor_examcode = 'ABC123';
        quizaccess_rproctor::save_settings($quiz);

        unset($quiz->rproctor_enabled, $quiz->rproctor_examcode);
        quizaccess_rproctor::save_settings($quiz);
        $this->assertTrue($DB->record_exists('quizaccess_rproctor', ['quizid' => $quiz->id]));
    }
}
