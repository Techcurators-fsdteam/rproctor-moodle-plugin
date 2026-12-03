# Changelog

## 1.0.0 (2026-12-03) — first release (beta)

- Quiz setting: **Require RProctor proctoring**, with the quiz's RProctor exam code.
- Students can only start or continue a proctored quiz while they have a live RProctor session; others get a **Start proctored session** button with their Moodle name and email pre-filled.
- Fails closed when RProctor is unreachable or the plugin isn't configured, with distinct messages for a rejected API key, an unknown exam code, and a user with no email address.
- Teachers previewing a quiz are never blocked.
- Privacy API metadata provider; backup and restore of per-quiz settings.
