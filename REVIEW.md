# Pass The Paper — Senior PHP Engineer Review

Reviewed: `pass-the-paper-v1/` (as uploaded). Produced: `pass-the-paper-v2/` (fixed/improved,
same stack — PHP, MySQL, vanilla JS, no frameworks, no build system).

Overall: a well-scoped, sensible little app for what it needs to do. The core game loop is
sound. But it shipped with one data-loss bug and one privacy/spoiler bug that would have hurt
tomorrow if they'd gone live untouched, plus a handful of smaller issues worth fixing before
24 people hit it from their phones at once.

## 1. Bugs

- **Critical — `admin/reset.php` wiped all comments on any request, including a bare `GET`.**
  There was no `$_SERVER['REQUEST_METHOD']` check, and `check_csrf()` only validates when the
  method is `POST` — so a `GET` request skipped the CSRF check entirely and ran straight into
  `DELETE FROM comments`. A shared link, a link-preview bot (Slack/Teams/WhatsApp unfurling),
  browser prefetch, or a stray tab autocomplete to that URL would have silently deleted every
  submission with no confirmation. **Fixed**: `reset.php` now returns `405` on non-`POST`,
  still checks CSRF, and the dashboard button stays disabled until you type `RESET` into a
  confirmation field, on top of a JS `confirm()`.
- **`reveal.php` / `printable.php` had no authentication.** Given the entire point of "reveal
  mode" is a controlled moment, anyone who knew or guessed the URL — including participants
  mid-game — could see every comment (and, with anonymous mode off, who wrote it) before the
  organiser was ready. **Fixed**: both now require an admin session, the same as the rest of
  `/admin/`.
- **Reveal navigation was inconsistent**: "Next" wrapped around from the last participant back
  to the first; "Previous" didn't wrap from the first back to the last. **Fixed**: both wrap
  now, and a position indicator ("N of 24") was added.
- **The countdown timer discarded typed input.** If skipping was allowed and the timer hit
  zero while someone was still typing, the JS forced `skip=1` and threw away what they'd
  written. **Fixed**: on timeout, if the textarea has content it's submitted as a comment
  instead of being discarded; only an empty box triggers an auto-skip.
- **`done.php` never verified completion.** Anyone could navigate there directly and see "you're
  done" without having actually finished. Low stakes, but sloppy. **Fixed**: it now checks
  `progress_for()` and bounces back to `play.php` if there's anything left.
- **No protection against duplicate/wrong-name device sessions.** With 24 names in a `<select>`
  on a small phone screen, someone picking the wrong name (or two people sharing a phone) was
  a near-certainty. The old code would silently `INSERT IGNORE` and the second device would
  believe its submission succeeded when it was actually dropped by the unique constraint.
  **Fixed**: a lightweight "device claim" (see Security, below) surfaces this as a warning
  before it causes silent data loss, plus an admin "release" button and a participant-facing
  "switch identity" link for the reverse case.
- **Missing index**: `comments` had no index on `target_participant_id` alone, which every
  results/reveal/printable query filters by. Irrelevant at 24×23 rows, but free to fix, so it's
  in `install.sql`.

## 2. Security issues

- **CSRF coverage was incomplete.** Only admin forms carried a CSRF token; the participant-facing
  join form (`index.php`) and comment form (`play.php`) did not, despite both being
  session-authenticated POSTs. A malicious page could have auto-submitted comments or spammed
  skips on a logged-in participant's behalf. **Fixed**: every state-changing form now carries
  and checks a token.
- **CSV export was vulnerable to formula/CSV injection.** A comment or name starting with
  `=`, `+`, `-`, or `@` would be interpreted as a formula by Excel/Sheets on open — a known
  OWASP-listed risk for any free-text CSV export. **Fixed**: cells are neutralised with a
  leading `'` when they start with a risky character, and a UTF-8 BOM was added so accented
  names/emoji don't get mangled in Excel.
- **No brute-force protection on the admin login.** `hash_equals()` was already timing-safe,
  but nothing stopped unlimited password guesses against the single shared admin password.
  **Fixed**: session-based throttle — 5 failed attempts locks out for 30 seconds.
- **No session hardening.** Session cookies used PHP defaults (no `HttpOnly` guarantee framing,
  no `SameSite`, no `Secure` flag), and neither login nor the participant join regenerated the
  session ID on privilege change (session fixation). **Fixed**: cookies are now `HttpOnly`,
  `SameSite=Lax`, `Secure` when HTTPS is detected, and both login paths call
  `session_regenerate_id(true)`.
- **No security headers.** Added a baseline set (`X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, and a same-origin `Content-Security-Policy`) since the app needs zero
  external resources anyway — an easy win with no downside.
- **Unhandled DB exceptions could leak internals.** If the database connection failed or a
  query errored, the raw `PDOException` would bubble up. Depending on the host's
  `display_errors` default (shared hosts vary, and 20i's default isn't guaranteed off), that
  can mean a stack trace with file paths on screen. **Fixed**: a global exception handler and a
  self-contained friendly error page in `includes/db.php`; nothing sensitive is ever echoed
  unless `DEBUG_MODE` is explicitly turned on.
- **`install.sql`/`README.md`/`includes/` were directly downloadable.** Nothing in v1 stopped a
  browser from requesting `/install.sql` (schema + default PIN) or `/includes/config.php`
  (harmless if PHP executes it as intended, but a defense-in-depth gap on shared hosting where
  handler misconfiguration is not unheard of). **Fixed**: `.htaccess` denies `.sql`/`.md`
  requests at the root and denies all direct access to `includes/`.

## 3. Mobile UX

- Viewport meta upgraded (`maximum-scale=1, viewport-fit=cover`) and safe-area padding added so
  content isn't hidden behind the iPhone notch/home-indicator area.
- Added `theme-color` and `robots: noindex, nofollow` (internal tool, no reason for it to be
  indexable).
- Live character counter on the comment box (160 max was silently enforced before; now visible).
- Submit/Skip buttons disable themselves on tap to prevent duplicate submissions from a fast
  double-tap on a touch screen.
- Comment drafts are now saved to `localStorage` per-target as the user types and restored if
  the page reloads or a submit fails on a flaky connection — the biggest realistic risk for 24
  phones on venue wifi.
- An offline banner appears via `navigator.onLine` if connectivity drops mid-game.
- A "Not you? Switch identity" link was added to `play.php`/`done.php` for the inevitable
  wrong-name mis-tap.
- `inputmode`/`enterkeyhint`/`autocapitalize` attributes added to the PIN and comment fields.

## 4. Admin dashboard

- Live auto-refresh (polls a new JSON endpoint, `admin/status.php`, every 6s) so the organiser
  doesn't have to keep hitting reload during the event.
- Participant table now sorts **least-progress-first** and shows a proper not‑started /
  in‑progress / done status pill, so stragglers are obvious at a glance instead of buried in
  alphabetical order.
- Game PIN and a ready-to-share join URL are shown prominently at the top of the dashboard.
- Reset is now behind a typed `RESET` confirmation as well as the existing `confirm()` dialog.
- Added a "release a stuck device claim" tool for the organiser to unblock someone who joined
  on the wrong phone.

## 5. Reveal mode

- Now requires admin login (see Security) — this was the main fix, since an unauthenticated
  reveal defeats the entire point of a "reveal".
- Added a position counter ("N of 24"), consistent wraparound on Previous/Next, and a
  keyboard-shortcut mode (←/→/space) for whoever's driving the projector with a clicker.
- Added a "Skip empty" toggle so the presenter isn't stuck standing on someone with zero
  comments if the game wraps up before everyone's finished.

## 6. Exports

- Fixed CSV/formula injection and added a UTF-8 BOM (see Security).
- Added a `submitted_at` timestamp column and a dated filename
  (`pass-the-paper-comments-2026-07-10.csv`).

## 7. Resilience and error handling

- Global exception handler + friendly fallback page instead of raw PHP errors (see Security).
- `admin/reset.php` now runs inside a transaction, so a mid-operation failure can't leave the
  database half-cleared.
- Duplicate-name inserts in `admin/participants.php` now show a clear "that name already
  exists" message instead of an uncaught constraint-violation exception.
- Login lockout and the device-claim system both reduce the two most likely real-world failure
  modes at a live event: someone hammering the wrong PIN, and 24 people fat-fingering a
  dropdown.

## 8. Visual design

- Introduced CSS custom properties for the palette instead of hard-coded hex values scattered
  through one long line, making future tweaks trivial.
- Added status pills, a proper warning-state color (distinct from error), disabled/active button
  states, a low-time timer color change, and smoother transitions.
- Kept the existing bold "neubrutalist" look (thick borders, hard drop shadows, big tap
  targets) — it suits a fun, informal team event and was already working well; this was a
  polish pass, not a redesign.

## 9. 20i shared hosting compatibility

- No changes needed to the core stack assumptions (PHP 8, PDO MySQL, no Composer/build step) —
  v1 already targeted this correctly.
- Added `.htaccess` using `mod_authz_core` (`Require all denied`) with an `Order deny,allow`
  fallback for older Apache, since shared-host Apache versions vary.
- Added `PDO::ATTR_TIMEOUT` and explicit `date_default_timezone_set('Europe/London')` since
  shared-host PHP defaults for both are inconsistent across providers.
- Everything remains pure PHP/MySQL/vanilla JS with zero external network calls, so nothing
  here depends on outbound connectivity, Composer, Node, or any capability shared hosting
  commonly lacks.

## What I'd still flag as a live-event judgement call, not a bug

- The friendly-word filter (`FLAGGED_WORDS`) is intentionally simple and easy to get around —
  it's a nudge, not moderation. Fine for a trusted 24-person internal audience; worth knowing
  it's not a hard filter.
- The device-claim system is a **soft** warning with an override, not a hard lock — deliberately,
  so a legitimate participant switching phones (or a false positive from a shared network IP)
  is never locked out. If you want it stricter, that's a one-line change in
  `helpers.php::claim_participant()`.
