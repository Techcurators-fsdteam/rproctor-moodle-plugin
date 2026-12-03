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

/**
 * Unit tests for the RProctor status client.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_rproctor\client
 */
final class client_test extends \advanced_testcase {
    /**
     * A live, released session unlocks the quiz.
     */
    public function test_live_response(): void {
        $r = client::parse_status_response(json_encode([
            'success' => true,
            'data' => ['live' => true, 'status' => 'active', 'sessionId' => 's1'],
        ]));
        $this->assertSame(client::LIVE, $r['outcome']);
        $this->assertSame('active', $r['status']);
    }

    /**
     * Anything but an explicit boolean true stays locked.
     */
    public function test_not_live_responses(): void {
        foreach ([false, 'true', 1, null] as $live) {
            $r = client::parse_status_response(json_encode([
                'success' => true,
                'data' => ['live' => $live, 'status' => 'completed'],
            ]));
            $this->assertSame(client::NOT_LIVE, $r['outcome']);
        }
    }

    /**
     * Malformed or failed responses fail closed.
     */
    public function test_bad_responses_fail_closed(): void {
        foreach (['', 'not json', '{"success":false}', '{"success":true}', '{"success":true,"data":"x"}'] as $body) {
            $this->assertSame(client::UNAVAILABLE, client::parse_status_response($body)['outcome']);
        }
    }

    /**
     * The start link pre-fills the student's name and email.
     */
    public function test_start_url(): void {
        $this->resetAfterTest();
        set_config('appurl', 'https://proctoring.rabbitt.ai/', 'quizaccess_rproctor');
        $url = client::start_url('ABC123', 'Asha Rao', 'asha@school.edu')->out(false);
        $this->assertStringStartsWith('https://proctoring.rabbitt.ai/exam/ABC123?', $url);
        $this->assertStringContainsString('name=Asha%20Rao', $url);
        $this->assertStringContainsString('email=asha%40school.edu', $url);
    }

    /**
     * Without a secret key the plugin reports itself as not configured, and makes no request.
     */
    public function test_not_configured_without_key(): void {
        $this->resetAfterTest();
        set_config('secretkey', '', 'quizaccess_rproctor');
        $this->assertSame(client::NOT_CONFIGURED, client::check_live('ABC123', 'a@b.co')['outcome']);
    }

    /**
     * Configuration errors get their own outcomes; other failures fail closed.
     */
    public function test_interpret_response_http_codes(): void {
        $live = json_encode(['success' => true, 'data' => ['live' => true, 'status' => 'active']]);
        $this->assertSame(client::LIVE, client::interpret_response(200, $live)['outcome']);
        $this->assertSame(client::KEY_REJECTED, client::interpret_response(401, '')['outcome']);
        $this->assertSame(client::KEY_REJECTED, client::interpret_response(403, '')['outcome']);
        $this->assertSame(client::EXAM_NOT_FOUND, client::interpret_response(404, '')['outcome']);
        foreach ([0, 400, 429, 500, 502, 503] as $code) {
            // A "live" body must never unlock the quiz unless the status is 200.
            $this->assertSame(client::UNAVAILABLE, client::interpret_response($code, $live)['outcome']);
        }
    }
}
