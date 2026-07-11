# Pass The Paper v2

A small mobile-first PHP/MySQL web app for the Lucidica Strategy Away Day appreciation game.

This is v2 — a security and reliability pass over v1, plus UX and admin improvements. See
`../REVIEW.md` at the repo root for the full engineering review this was based on.

## What it does

- Preloads 24 participants: Ugo, Mariana, Maria, Ali, Diana, Claudia, Rebecca, Anastasia, Joe, Simone, Simion, Jamal, Sean, Kunle, Mike, Andriy, Valentyna, Olha, Gozde, Edo, Olena, Parinaz, Larissa, Thomas.
- Participants join with their name and the game PIN.
- Each participant sees every other person once, in a random order.
- They write a short kind/funny/thoughtful comment, or skip if enabled.
- Admin dashboard shows live progress and highlights stragglers.
- Results can be viewed, printed, revealed on a projector, or exported as CSV — all now require admin login.

## Requirements

- PHP 8.1 or newer (the code uses the `never` return type). On 20i, set this in
  hosting control panel → PHP version before importing anything.
- MySQL or MariaDB
- PDO MySQL enabled
- Standard shared Linux hosting such as 20i (Apache + `.htaccess` support)

## Install

1. Create a MySQL database and database user in your hosting control panel.
2. Import `install.sql` into the database (use `upgrade-v1-to-v2.sql` instead if you already imported v1's schema and have live data you want to keep).
3. Upload all files to your website folder, for example `/public_html/pass-the-paper/`.
4. Edit `includes/config.php` with your database credentials.
5. Change the admin password in `includes/config.php`.
6. Open `/admin/login.php` and sign in.
7. Check settings and adjust PIN/timer if needed.
8. Send participants to `/index.php`.

## Default settings

- Game PIN: `SAD2026`
- Admin password: `change-me-now`
- Timer: 15 seconds
- Anonymous mode: on
- Skipping: on

## Important before using live

- Change the admin password and the game PIN in `includes/config.php` / Settings.
- Test on at least two phones, including one on mobile data (not just venue wifi).
- Use "Reset comments only" before starting the real activity if you ran a test.
- Sign in to `/admin/login.php` on the laptop/browser you'll use for the projector **before** the event — Reveal mode and Printable results now require an admin session.

## Branding

The app uses Lucidica's actual brand blue (`#3053fe`), navy (`#14192e`), the
Lucidica wordmark/icon, and Open Sans — pulled from lucidica.co.uk. The logo
(`assets/img/lucidica-logo.webp`), favicons, and the Open Sans font file are
bundled locally rather than loaded from Google Fonts or the Lucidica site at
runtime, so the app still has zero external dependencies and keeps working
if venue wifi is patchy or a phone is offline for a moment mid-load.

## Personal results (each participant's own comments)

Once the exercise is over, open the dashboard and click **Release results to
participants** (in the "Personal results" card). From that point on, anyone
who refreshes their phone (they'll be sitting on `done.php`, whether they
finished commenting on everyone or not) sees just the comments other people
wrote about *them* — never anyone else's — with a "Print / Save as PDF"
button so they can keep a copy. Un-release at any time to hide it again;
nothing is deleted, it's purely a visibility toggle stored in
`game_settings.results_released`.

## What changed from v1

- **Fixed a data-loss bug**: `admin/reset.php` used to wipe all comments on any request, including a plain `GET` (no method check, and the CSRF check only ran for `POST`). It now requires `POST` + a valid CSRF token, runs in a transaction, and the dashboard button stays disabled until you type `RESET`.
- **Fixed a spoiler/privacy bug**: `reveal.php` and `printable.php` had no authentication at all — anyone with the link could read every comment before the official reveal. Both now require admin login.
- CSRF protection extended to every form, including the participant-facing join and comment forms (previously only admin forms were covered).
- A "device claim" check warns if two phones try to use the same name (soft warning with an override, plus an admin "release" button) — the realistic failure mode of 24 people picking their name from a dropdown on a phone.
- Session cookies are hardened (`HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS is detected), and a basic CSP / security header set is applied.
- CSV export now blocks formula/CSV injection and includes a UTF-8 BOM so accented names and emoji display correctly in Excel.
- A friendly error page and a global exception handler replace raw PHP stack traces if the database hiccups.
- Login is throttled after 5 failed attempts.
- The admin dashboard now auto-refreshes, shows the PIN and join link prominently, and sorts participants by least progress first so you can see who needs a nudge.
- The timer no longer discards a comment someone was mid-typing when it hits zero — it submits what they wrote instead of forcing a skip.
- `.htaccess` added to block direct access to `includes/`, `install.sql` and `README.md`.

## Reset options

In the admin dashboard, type `RESET` to unlock the buttons:

- Reset comments only: keeps participants/settings, clears all submissions and device claims.
- Reset everything: clears comments and restores the original 24 participant list.

## Folder structure

```text
pass-the-paper-v2/
  index.php
  play.php
  done.php
  switch.php
  printable.php
  reveal.php
  install.sql
  upgrade-v1-to-v2.sql
  README.md
  .htaccess
  assets/
    app.css
    app.js
  includes/
    config.php
    db.php
    helpers.php
    .htaccess
  admin/
    login.php
    logout.php
    index.php
    status.php
    participants.php
    settings.php
    results.php
    export.php
    reset.php
```
