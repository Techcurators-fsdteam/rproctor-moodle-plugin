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
 * English strings for the RProctor quiz access rule.
 *
 * @package    quizaccess_rproctor
 * @copyright  2026 Rabbitt AI
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apiurl'] = 'RProctor API URL';
$string['apiurl_desc'] = 'Leave the default unless RProctor support gives you a different address.';
$string['appurl'] = 'RProctor app URL';
$string['appurl_desc'] = 'Where students start their proctored session. Leave the default unless RProctor support gives you a different address.';
$string['enabled'] = 'Require RProctor proctoring';
$string['enabled_help'] = 'When enabled, students can only start or continue this quiz while they have a live RProctor proctoring session. Students without one are sent to RProctor, which checks their camera, microphone and screen sharing, takes a baseline photo, and then opens this quiz.';
$string['examcode'] = 'RProctor exam code';
$string['examcode_help'] = 'In RProctor, create an exam using "LMS Exam URL" and paste this quiz\'s link (copy it from the browser bar on the quiz page). Enter the exam code RProctor gives you here.';
$string['examcodeinvalid'] = 'Enter the RProctor exam code: 3 to 64 letters, numbers, hyphens or underscores.';
$string['examnotfound'] = 'This quiz is set up for RProctor proctoring, but RProctor doesn\'t recognise its exam code. Please tell your teacher.';
$string['keyrejected'] = 'This quiz requires RProctor proctoring, but RProctor rejected this site\'s API key. Please contact your site administrator.';
$string['noemail'] = 'This quiz is proctored by RProctor, which needs the email address on your Moodle profile. Add an email address to your profile, or contact your site administrator.';
$string['notconfigured'] = 'This quiz requires RProctor proctoring, but RProctor has not been set up on this site yet. Please contact your site administrator.';
$string['pluginname'] = 'RProctor proctoring';
$string['privacy:metadata:rproctor'] = 'To proctor a quiz, the student\'s name and email are sent to RProctor (by Rabbitt AI) to start the proctoring session. During the session, RProctor processes the student\'s webcam, microphone and screen as described in the RProctor privacy policy.';
$string['privacy:metadata:rproctor:email'] = 'The student\'s email address, used to match the student\'s RProctor session to this Moodle account.';
$string['privacy:metadata:rproctor:fullname'] = 'The student\'s full name, pre-filled on the RProctor session start page.';
$string['requiresrproctor'] = 'This quiz is proctored by RProctor. You will need a webcam, a microphone and permission to share your screen.';
$string['secretkey'] = 'RProctor secret API key';
$string['secretkey_desc'] = 'Your institution\'s secret API key from the RProctor dashboard (Settings → API keys). It stays on this Moodle server and is never shown to students.';
$string['sessionended'] = 'Your RProctor session for this quiz has ended. Start a new proctored session to continue.';
$string['settingsintro'] = 'Connect Moodle to RProctor so teachers can require AI proctoring on quizzes. You need an RProctor account: create one at proctoring.rabbitt.ai (free developer keys, then per-candidate pricing).';
$string['startsession'] = 'Start proctored session';
$string['startsessionfirst'] = 'This quiz is proctored by RProctor. Start your proctored session first: after the camera, microphone and screen checks, RProctor opens this quiz for you.';
$string['unavailable'] = 'We couldn\'t confirm your RProctor session right now. Please wait a moment and reload this page.';
