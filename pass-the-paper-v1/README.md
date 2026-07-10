# Pass The Paper v1

A small mobile-first PHP/MySQL web app for the Lucidica SAD activity.

## What it does

- Preloads 24 participants: Ugo, Mariana, Maria, Ali, Diana, Claudia, Rebecca, Anastasia, Joe, Simone, Simion, Jamal, Sean, Kunle, Mike, Andriy, Valentyna, Olha, Gozde, Edo, Olena, Parinaz, Larissa, Thomas.
- Participants join with their name and the game PIN.
- Each participant sees every other person once, in a random order.
- They write a short kind/funny/thoughtful comment, or skip if enabled.
- Admin dashboard shows progress and results.
- Results can be viewed, printed, revealed on a projector, or exported as CSV.

## Requirements

- PHP 8+
- MySQL or MariaDB
- PDO MySQL enabled
- Standard shared Linux hosting such as 20i

## Install

1. Create a MySQL database and database user in your hosting control panel.
2. Import `install.sql` into the database.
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

- Change the admin password.
- Change the game PIN.
- Test on at least two phones.
- Use Reset comments only before starting the real activity.

## Reset options

In the admin dashboard:

- Reset comments only: keeps participants/settings, clears all submissions.
- Reset everything: clears comments and restores the original 24 participant list.

## Folder structure

```text
pass-the-paper-v1/
  index.php
  play.php
  done.php
  printable.php
  reveal.php
  install.sql
  README.md
  assets/
    app.css
    app.js
  includes/
    config.php
    db.php
    helpers.php
  admin/
    login.php
    logout.php
    index.php
    participants.php
    settings.php
    results.php
    export.php
    reset.php
```
