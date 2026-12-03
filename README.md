# RProctor proctoring for Moodle quizzes (`quizaccess_rproctor`)

A Moodle quiz access rule that requires a live **RProctor** AI proctoring session before a student can start or continue a quiz.

RProctor runs in the student's normal desktop browser — no browser extension. It checks identity and the environment, then monitors webcam, microphone and screen while the quiz is open. Proctors can watch live, and every flag comes with timestamped evidence and a trust score for review.

> **Requires an RProctor account.** RProctor is a subscription service by Rabbitt AI: free developer keys to try it, then per-candidate pricing. Sign up at <https://proctoring.rabbitt.ai>.

## How it works

1. A teacher turns on **Require RProctor proctoring** in the quiz settings and enters the quiz's **RProctor exam code**.
2. When a student opens the quiz, Moodle asks RProctor (server-to-server, using your institution's secret key) whether that student has a live proctoring session.
3. If not, the student sees **Start proctored session**. It opens RProctor with their Moodle name and email pre-filled.
4. RProctor checks camera, microphone and screen sharing, takes a baseline photo, and then opens the quiz.
5. Moodle confirms the live session and lets the student in. Teachers previewing the quiz are never blocked.

The student's Moodle **email** is how the RProctor session is matched to the Moodle account. If a student changes the pre-filled email in RProctor, the quiz stays locked.

If RProctor can't be reached, the quiz stays locked (fail closed) and the student is asked to try again. If RProctor rejects the site's API key or doesn't recognise the quiz's exam code, students see a message asking them to contact their administrator or teacher.

A confirmed live session is trusted for 60 seconds before Moodle asks RProctor again. When the student clicks **I have submitted** in RProctor (or the session ends), the quiz locks again within a minute. Reviewing a finished attempt is never blocked.

Students need an email address on their Moodle profile.

## Requirements

- Moodle 4.2 or later.
- An RProctor account and a **secret** API key.

## Installation

1. Copy this folder to `mod/quiz/accessrule/rproctor` in your Moodle installation (or install the ZIP via *Site administration → Plugins → Install plugins*).
2. Visit *Site administration → Notifications* to complete the installation.

## Setup

1. **Site administration → Plugins → Activity modules → Quiz → RProctor proctoring**
   - **RProctor secret API key**: from the RProctor dashboard (*Settings → API keys*). It stays on the Moodle server.
   - Leave the API and app URLs at their defaults unless RProctor support tells you otherwise.
2. For each quiz:
   1. In RProctor, create an exam with **LMS Exam URL** and paste the quiz's link (copy it from the browser bar on the quiz page). Note the exam code RProctor gives you.
   2. In the Moodle quiz settings, under **Extra restrictions on attempts**, set **Require RProctor proctoring** to *Yes* and enter the exam code.
   3. Align the quiz's open/close times and time limit with the RProctor exam.

## Troubleshooting

| Student sees | Cause | Fix |
| --- | --- | --- |
| "RProctor has not been set up on this site" | No secret key saved | Add the key in the plugin settings |
| "RProctor rejected this site's API key" | Key revoked, mistyped, or a publishable key | Paste a **secret** key from the RProctor dashboard |
| "RProctor doesn't recognise its exam code" | Code mistyped, or the exam belongs to another RProctor account | Copy the code from the RProctor exam again |
| Quiz stays locked after the RProctor checks | The email entered in RProctor differs from the Moodle profile email | Start again from the Moodle button and keep the pre-filled email |

## Privacy

This plugin stores no personal data in Moodle; its table holds only per-quiz settings. It sends the student's **name and email** to RProctor to start and match the proctoring session. During the session, RProctor processes the student's webcam, microphone and screen as described in the RProctor privacy policy: <https://proctoring.rabbitt.ai/privacy>. The plugin implements Moodle's Privacy API metadata provider.

## Support

- Documentation: <https://proctoring.rabbitt.ai/integrations/moodle>
- Contact: <https://proctoring.rabbitt.ai/contact>

## License

GNU GPL v3 or later. See [LICENSE](LICENSE).

© 2026 Rabbitt AI
