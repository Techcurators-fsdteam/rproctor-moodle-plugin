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
 * Server-to-server client for the RProctor attempt-status API.
 *
 * Calls GET {apiurl}/v1/sdk/assessment/status?examCode=...&email=... with the
 * institution's secret API key. The key is only ever sent from the Moodle
 * server; it never reaches a student's browser.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** Default API base URL (includes the /api prefix). */
    public const DEFAULT_API_URL = 'https://api.proctoring.rabbitt.ai/api';

    /** Default candidate-facing RProctor web app URL. */
    public const DEFAULT_APP_URL = 'https://proctoring.rabbitt.ai';

    /** Outcome: the student has a live RProctor session; the quiz may open. */
    public const LIVE = 'live';
    /** Outcome: no live session (not started, not released yet, or ended). */
    public const NOT_LIVE = 'not_live';
    /** Outcome: RProctor could not be reached or returned an error. */
    public const UNAVAILABLE = 'unavailable';
    /** Outcome: the plugin is not configured (no secret key). */
    public const NOT_CONFIGURED = 'not_configured';
    /** Outcome: RProctor rejected the site's secret key (revoked, wrong, or missing permission). */
    public const KEY_REJECTED = 'key_rejected';
    /** Outcome: RProctor has no exam with this code for the site's institution. */
    public const EXAM_NOT_FOUND = 'exam_not_found';

    /**
     * Ask RProctor whether this student has a live session for the exam.
     *
     * Fails closed: anything other than an explicit "live" answer keeps the quiz locked.
     *
     * @param string $examcode RProctor exam code configured on the quiz.
     * @param string $email The Moodle user's email address.
     * @return array ['outcome' => one of the constants above, 'status' => ?string]
     */
    public static function check_live(string $examcode, string $email): array {
        $secret = trim((string) get_config('quizaccess_rproctor', 'secretkey'));
        if ($secret === '') {
            return ['outcome' => self::NOT_CONFIGURED, 'status' => null];
        }

        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $url = self::api_url() . '/v1/sdk/assessment/status';
        $curl = new \curl(['ignoresecurity' => false]);
        $curl->setHeader([
            'Authorization: Bearer ' . $secret,
            'Accept: application/json',
        ]);
        $curl->setopt(['CURLOPT_TIMEOUT' => 10, 'CURLOPT_CONNECTTIMEOUT' => 5]);

        $body = $curl->get($url, ['examCode' => $examcode, 'email' => $email]);
        $info = $curl->get_info();
        $httpcode = $curl->get_errno() ? 0 : (int) ($info['http_code'] ?? 0);
        if ($httpcode !== 200) {
            debugging('quizaccess_rproctor: status check failed (HTTP ' . $httpcode . ')', DEBUG_DEVELOPER);
        }
        return self::interpret_response($httpcode, (string) $body);
    }

    /**
     * Map an HTTP status and body to an outcome. Public so it can be unit-tested.
     *
     * 401/403 and 404 are configuration problems that reloading won't fix, so they
     * get their own outcomes (and messages). Everything else that isn't a 200 with
     * an explicit "live" answer fails closed as UNAVAILABLE.
     *
     * @param int $httpcode HTTP status code, or 0 if the request failed.
     * @param string $body Raw response body.
     * @return array ['outcome' => string, 'status' => ?string]
     */
    public static function interpret_response(int $httpcode, string $body): array {
        if ($httpcode === 401 || $httpcode === 403) {
            return ['outcome' => self::KEY_REJECTED, 'status' => null];
        }
        if ($httpcode === 404) {
            return ['outcome' => self::EXAM_NOT_FOUND, 'status' => null];
        }
        if ($httpcode !== 200) {
            return ['outcome' => self::UNAVAILABLE, 'status' => null];
        }
        return self::parse_status_response($body);
    }

    /**
     * Interpret the API's JSON response. Public so it can be unit-tested.
     *
     * @param string $body Raw JSON body: { success, message, data: { live, status, ... } }.
     * @return array ['outcome' => string, 'status' => ?string]
     */
    public static function parse_status_response(string $body): array {
        $json = json_decode($body, true);
        if (!is_array($json) || empty($json['success']) || !isset($json['data']) || !is_array($json['data'])) {
            return ['outcome' => self::UNAVAILABLE, 'status' => null];
        }
        $data = $json['data'];
        $status = isset($data['status']) && is_string($data['status']) ? $data['status'] : null;
        $live = ($data['live'] ?? false) === true;
        return ['outcome' => $live ? self::LIVE : self::NOT_LIVE, 'status' => $status];
    }

    /**
     * The candidate-facing link that starts the RProctor session for this
     * student, with their Moodle name and email pre-filled.
     *
     * @param string $examcode RProctor exam code.
     * @param string $fullname Student's full name.
     * @param string $email Student's email.
     * @return \moodle_url
     */
    public static function start_url(string $examcode, string $fullname, string $email): \moodle_url {
        $base = rtrim((string) (get_config('quizaccess_rproctor', 'appurl') ?: self::DEFAULT_APP_URL), '/');
        return new \moodle_url($base . '/exam/' . rawurlencode($examcode), [
            'name' => $fullname,
            'email' => $email,
        ]);
    }

    /**
     * Configured API base URL without a trailing slash.
     *
     * @return string
     */
    protected static function api_url(): string {
        return rtrim((string) (get_config('quizaccess_rproctor', 'apiurl') ?: self::DEFAULT_API_URL), '/');
    }
}
