# Target Tracker: project overview

This file explains the project so a new developer or AI assistant can get oriented quickly.

## What it is
A personal web app for tracking projects and work. The owner used to keep this in notepad files for years. Everything is a **target**, and every target can have **sub-targets**, nested to any depth. Each target has a status, optional dates, skills/tools needed, and free-text details.

It is a single-user app behind a password login, hosted on ordinary shared PHP hosting. A mobile app and desktop app may come later, so keep the data model and the `api.php` endpoint simple and reusable.

## Main features
- **Nested targets:** add, rename (double-click the title), reorder (up/down), delete (always asks for confirmation, and says how many sub-targets go with it).
- **Statuses:** Not started, In progress, Blocked, On hold, Done. Tabs across the top filter by status and show counts. The first tab, **Active**, shows only targets that are not done. Done targets are listed under the **Archive** tab. The archive is only a view of `status: done`; nothing is moved or deleted in the saved data. A done parent stays in Active while any sub-target under it is still open, and an open parent is shown in Archive above its done sub-targets. Marking something Done shows a short Undo message. Marking a parent Done marks all children Done. A circle at the left of each row toggles Done and shows a check mark with a struck-through title.
- **Progress:** parents show done/total of their leaf sub-targets with a progress bar.
- **Details side panel:** click a row to open its panel on the right with title, status, start date, work length in days, deadline, skills, long notes, sub-target list and delete.
- **Work dates:** deadline is automatically start date + number of days. It can be overridden by hand, and a link resets it to automatic.
- **Skills/tools tags:** reusable tags such as "ChatGPT" or "Research" that can be attached to targets. There is a Skills manager (add, rename, delete, usage counts), a skill filter, and clickable chips. Deleting a skill removes it from all targets.
- **Deadline alerts:** a bell with a count of overdue, due-today and due-within-2-days targets, a once-a-day banner, and optional browser notifications.
- **Email digests:** a morning email at Fajr and an evening email at Isha, listing overdue, due today, due soon and in-progress targets.
- **Settings page:** city and country with calculation method (shows today's prayer times and sets the time zone), email address and on/off switches, SMTP mail server, cron command, and password change.
- **Search** across titles, details and skill names.

## Tech stack
- Plain **PHP** (7.4+), no framework, no database, no build step.
- Front end is one page, `index.php`, with inline CSS and vanilla JavaScript (no libraries).
- Data is stored as **JSON files** in `data/` on the server.
- Prayer times come from the free Aladhan API, called by the server.
- Email goes through SMTP using a small SMTP client written in plain PHP (`lib.php`), falling back to PHP `mail()` if SMTP is not configured.
- Deployment is **GitHub Actions** uploading over FTP.

## File layout
| File | Purpose |
|---|---|
| `index.php` | Login page, and the whole app UI (HTML, CSS, JS). The server embeds the current data into the page as `window.__BOOT`. |
| `api.php` | JSON endpoint. Loads and saves data, settings, prayer times, test email, password change. |
| `lib.php` | Shared helpers: sessions, login and remember-me, data and settings files, prayer times, digest builder, SMTP client. |
| `digest.php` | Run by cron. Sends the Fajr and Isha emails once per day each. |
| `config.sample.php` | Template for `config.php` (password hash and a data-file token). The real `config.php` is generated at deploy time and is never committed. |
| `.htaccess`, `data/.htaccess`, `data/index.php` | Block direct web access to `config.php`, `lib.php` and the `data/` folder. |
| `.github/workflows/deploy.yml` | The deploy workflow. |

## How data is stored
All runtime files live in `data/` and are **not in git** (see `.gitignore` and the deploy `exclude` list). File names carry a secret token so they are not guessable:
- `targets-<token>.json`: `{rev, data:{items:[...], skills:[...]}}`. A target is `{id, title, status, start, days, due, dueManual, note, tags:[skillId], open, kids:[...]}`. Status values: `todo`, `doing`, `blocked`, `hold`, `done`. A skill is `{id, name}`.
- `auth-<token>.json`: a password hash set from the app, plus remember-me tokens.
- `settings-<token>.json`: email address, city, country, time zone, switches, SMTP settings, and the cron key.
- `prayer-*.json` and `sent-*.json`: a daily prayer-time cache and a record of which digests were already sent.

Saving: the browser sends the whole data object with the revision number it loaded. The server rejects it with HTTP 409 if the revision changed (edited elsewhere), keeps a `.bak` of the previous file, and writes atomically under a file lock.

## Security model
- Single password, hashed with `password_hash`. A "keep me logged in" cookie lasts 180 days (stored hashed server-side).
- State-changing requests need a session-bound CSRF header. Login attempts are slowed and limited.
- The password set in the app overrides the one generated at deploy time, so redeploys never reset it.
- Secrets (the login password, FTP details, SMTP password, cron key) are kept in GitHub secrets or in `data/` on the server. They must never be committed. The repo is public.

## Deploy
Every push to `main` runs the workflow: it generates `config.php` from the `APP_PASSWORD` secret, then uploads the code via FTP (with one automatic retry after a longer timeout). It excludes the runtime files in `data/`, so saved data is never overwritten. Required repository secrets: `FTP_SERVER`, `FTP_PORT`, `FTP_USERNAME`, `FTP_PASSWORD`, `APP_PASSWORD`. Optional variables: `FTP_DIR`, `FTP_PROTOCOL`.

## Email digests and cron
A cron job on the host calls `digest.php` every 10 minutes (the exact command with its private key is shown on the Settings page). Each run gets today's Fajr and Isha times for the saved city, and sends the morning or evening email once, within 6 hours after that prayer time, if that switch is on.

## Conventions for making changes
- Keep it dependency-free: plain PHP and vanilla JS, no build tools.
- Existing saved data must keep working. Add new fields as optional and default them in code. Never rename existing keys.
- Do not commit anything from `data/`, `config.php`, passwords, keys, emails or server details.
- Confirm destructive actions with the in-page confirm popup (browser `confirm()` is not used). Enter means OK, Esc means Cancel.
- After changing front-end code, check that the script still parses and click through the main flows. After changing PHP, run `php -l` on each file.
- Push to `main` to deploy, then confirm the GitHub Actions run succeeded.
