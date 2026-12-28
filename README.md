# QuizVerse

QuizVerse is an interactive web-development quiz platform for learning and practising HTML5, CSS3, JavaScript, PHP, and MySQL. Users can take category quizzes, try timed/game modes, review answers with explanations, track progress and leaderboards, earn badges/XP, and share results.

It is built as a server-rendered PHP application with vanilla JavaScript and CSS—no Node, Composer, or front-end build step is required.

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [Configuration](#configuration)
- [First run and admin](#first-run-and-admin)
- [Usage](#usage)
- [Database and migrations](#database-and-migrations)
- [Testing](#testing)
- [Contributing](#contributing)
- [Troubleshooting](#troubleshooting)
- [Project status and roadmap](#project-status-and-roadmap)
- [License](#license)

## Overview

QuizVerse is designed for learners who want short, focused quizzes with immediate feedback and a real review step. A typical flow is:

1. Register or log in.
2. Choose a category or open the [quiz library](browse.php) to search/filter/sort quizzes.
3. Answer questions, flag ones you want to revisit, and use the question navigator.
4. Review before submitting, then see results, explanations, and stats.
5. Retry missed questions, play game modes, and compete on the leaderboard.

The app also includes an admin console for managing categories, questions, users, reports, analytics, exports, and site settings.

## Features

- **Category quizzes** for HTML5, CSS3, JavaScript, PHP, and MySQL.
- **Quiz library** with title search, category/difficulty/level/tag filters, and sorting by recommended, recent, popular, or hardest.
- **Question navigator and flagging** — numbered status chips, a flag toggle, and a review modal with Answered/Unanswered/Flagged filters.
- **Review before submit** — filtered question review, jump-to-question, and a clear submit action.
- **Game modes** including Practice, Survival, Daily Challenge, Custom Builder, and Timed Blitz.
- **Results and review** — score, accuracy, time, percentile, pass/fail state, explanations, and grouped correct/incorrect review.
- **Missed-question practice** and attempt history.
- **Certificates v2** — unique certificate IDs, public verify page, QR codes, downloadable/printable certificates, and share links; email results require mail/SMTP configuration.
- **Gamification** — XP, levels, badges, streaks, and leaderboards.
- **Challenges** for 1v1-style contests.
- **Accounts and security** — registration/login, password reset, TOTP two-factor authentication, rate limiting, audit logging, and prepared statements.
- **Profiles** — public/private profile pages, bookmarks, and stats.
- **Admin console** — users, questions, categories, analytics, reports, audit log, exports, and settings.
- **Responsive UI** with light/dark themes, mobile navigation, and Arabic RTL support.
- **Internationalization** for English, Nepali, Hindi, Spanish, French, Arabic, and German.
- **PWA manifest and icons** are included; the service worker is intentionally network-only and is not registered by current pages.

## Tech stack

| Layer | Technology |
|---|---|
| Server | PHP 8.1+ |
| Database | MariaDB 10.3+ (target), MySQL 8 may need migration adjustments |
| Web server | Apache with `mod_rewrite` and `mod_headers` (XAMPP, IIS, or similar) |
| Front end | HTML5, CSS3, vanilla JavaScript |
| Database access | PDO MySQL with prepared statements |
| Build tools | None |
| Email | Optional SMTP via `config/mail.php` |

There are no Composer dependencies, npm packages, or build commands. The app is served directly by PHP/Apache.

## Prerequisites

- PHP 8.1+ with the `pdo_mysql` extension.
- MariaDB 10.3+ or MySQL 8 (the migration scripts are MariaDB-oriented).
- Apache with `mod_rewrite` and `mod_headers` (XAMPP includes these by default).
- A modern browser.
- Optional: SMTP credentials for password resets and email results.

For a quick local check, XAMPP/WAMP/MAMP or a PHP development server can work. The included `.htaccess` assumes Apache; on Nginx, equivalent configuration is needed.

## Installation

### Local setup with XAMPP (Windows example)

1. Install/start XAMPP and start **Apache** and **MySQL** from the Control Panel.
2. Copy the project folder into `C:\xampp\htdocs`. The current folder name contains a space (`Quiz app`); renaming it to `quizverse` is recommended to avoid encoded URLs:
   ```text
   C:\xampp\htdocs\quizverse
   ```
3. Create a database. Using the MySQL client:
   ```bat
   "C:\xampp\mysql\bin\mysql.exe" -u root -p -e "CREATE DATABASE quizverse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```
   Or create it in phpMyAdmin.
4. Import the base schema:
   ```bat
   "C:\xampp\mysql\bin\mysql.exe" -u root -p quizverse < database\schema.sql
   ```
   In phpMyAdmin, select the database and use **Import** → `database/schema.sql`.
5. Apply the additional migrations. Either run the CLI:
   ```bat
   C:\xampp\php\php.exe tools\migrate.php
   ```
   or import `database/full_migration.sql` through phpMyAdmin. The migration is idempotent and safe to re-run.
6. Update the database credentials in [`config/db.php`](config/db.php), or set the `QUIZ_DB_*` environment variables if your server supports them:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3306');
   define('DB_NAME', 'quizverse');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
   The checked-in defaults point to the original InfinityFree database; replace them before use.
7. Visit the app:
   ```text
   http://localhost/quizverse/
   ```
   If you keep the folder name with a space, use:
   ```text
   http://localhost/Quiz%20app/
   ```
8. Register a user, then make that user an administrator with SQL (see [First run and admin](#first-run-and-admin)).

### Deployment notes

- For InfinityFree or shared hosting: upload the files to the web root or a subfolder, create the MySQL database in the hosting panel, import `database/schema.sql`, run/import `database/full_migration.sql`, and update `config/db.php` with the hosting panel's database host/name/user/password.
- If the app is installed in a subfolder, update [`manifest.json`](manifest.json) `start_url` and `scope` to match the subfolder.
- Ensure `uploads/avatars` is writable if you use avatar uploads.
- Use HTTPS in production. The app sends `no-store` cache headers through `.htaccess`; keep `mod_headers` enabled.
- For email, configure SMTP in [`config/mail.php`](config/mail.php) or set the `QUIZ_SMTP_*` / `QUIZ_MAIL_FROM` / `QUIZ_MAIL_NAME` environment variables.

## Configuration

### Database

[`config/db.php`](config/db.php) reads values from `QUIZ_DB_HOST`, `QUIZ_DB_PORT`, `QUIZ_DB_NAME`, `QUIZ_DB_USER`, and `QUIZ_DB_PASS`, with hardcoded fallbacks. Editing the file directly is the most reliable option on shared hosting.

### Mail

[`config/mail.php`](config/mail.php) supports:

| Variable | Purpose |
|---|---|
| `QUIZ_SMTP_HOST` | SMTP server host |
| `QUIZ_SMTP_PORT` | SMTP port (default 587) |
| `QUIZ_SMTP_USER` | SMTP username |
| `QUIZ_SMTP_PASS` | SMTP password |
| `QUIZ_MAIL_FROM` | From address |
| `QUIZ_MAIL_NAME` | From display name |

If SMTP is not configured, the app can fall back to PHP `mail()`, which is unreliable on many hosts. Password resets and result emails depend on working mail delivery.

### App settings

Site-level defaults live in [`config/settings.php`](config/settings.php) (`default_question_count`, `default_time_limit_seconds`, `registration_open`, `leaderboard_visible`, announcement settings, maintenance mode). Admins can change many of these from **Admin → Settings**.

### Other files

- [`database/schema.sql`](database/schema.sql) — fresh-install schema and seed data.
- [`database/full_migration.sql`](database/full_migration.sql) — incremental/idempotent migrations.
- [`tools/migrate.php`](tools/migrate.php) — applies the full migration.
- [`manifest.json`](manifest.json) — PWA manifest; update paths if the app is not served from `/Quiz%20app/`.
- `.htaccess` — no-cache response headers and rewrite rules.

## First run and admin

1. Open `register.php` and create an account.
2. Make it an administrator. Using the MySQL client:
   ```sql
   USE quizverse;
   UPDATE users SET role = 'admin' WHERE email = 'you@example.com';
   ```
   Or update the `role` column in phpMyAdmin.
3. Log in and open `admin/index.php`.

If you do not have an admin account yet, create a normal user first, then run the `UPDATE` above. Ensure the account is not suspended.

## Usage

Common pages:

- `index.php` — landing page/categories.
- `dashboard.php` — after login: stats, categories, recent activity.
- `browse.php` — search/filter/sort the quiz library.
- `quiz.php?category=html&difficulty=all` — play a category quiz. Difficulty can be `all`, `easy`, `medium`, or `hard`.
- `modes.php` — game modes and timed/challenge modes.
- `leaderboard.php` — rankings.
- `profile.php` — account/profile/stats.
- `verify.php?code=<certificate-code>` — public certificate verification.
- `public-profile.php?user=<id>` — public profile.
- `admin/index.php` — admin console.

Quiz flow: answer questions, use the navigator/flag controls, open **Review** for a filtered look at the quiz, and use **Submit Quiz** on the last question to reach the filtered pre-submit review. From results, users can retry missed questions, review answers, share, print/save as PDF, or challenge a friend.

The JSON API lives under `api/`. Most endpoints require a logged-in session and CSRF protection; page JavaScript in `assets/js/` shows how requests are shaped.

## Database and migrations

- Fresh installs: import `database/schema.sql`, then run the full migration.
- Existing installs: run `tools/migrate.php` or import `database/full_migration.sql`; it is designed to be re-runnable.
- The seed data includes five categories (HTML5, CSS3, JavaScript, PHP, MySQL), 50 questions, and a quiz catalog entry for each category/difficulty combination.
- Always back up the database before running migrations on production data.

## Testing

There is no formal automated test suite or CI pipeline in the repository yet. Manual smoke tests for a change should cover:

- Registration/login/logout and password reset.
- Starting a quiz, answering, flagging, opening the navigator, and using review filters.
- Submitting results, reviewing explanations, and retrying missed questions.
- Game modes and leaderboard updates.
- Admin login and question/user/category management.
- Mobile layout (narrow viewport) and Arabic/RTL if applicable.
- PHP syntax checks for changed files, e.g.:
  ```bat
  C:\xampp\php\php.exe -l path\to\file.php
  ```
- Re-running `tools/migrate.php` to confirm it remains idempotent.

Please include steps to reproduce, browser/OS, PHP/MySQL versions, and screenshots or console errors when reporting issues.

## Contributing

Contributions are welcome. Suggested workflow:

1. Open an issue for bugs or feature requests before large changes.
2. Fork/create a branch, e.g. `feature/quiz-search` or `fix/flag-navigator`.
3. Make focused changes. Follow the existing style: PHP 8, PDO prepared statements, escaped output, vanilla JavaScript, and no new build tooling unless agreed.
4. Test locally with a fresh or backed-up database, and run `php -l` on changed PHP files.
5. Do not commit database dumps, production credentials, or personal data. Keep secrets in local/environment configuration.
6. Open a pull request with a clear description, testing notes, and screenshots for UI changes.

Once a license is added, contributors should follow its terms. There is no automated test suite yet, so please test the affected user flows manually.

## Troubleshooting

- **Database connection errors** — check `config/db.php`, database name, host, user, password, and that MySQL/MariaDB is running.
- **`Unknown database` or missing tables** — import `database/schema.sql`, then run the migration.
- **Blank page/500 error** — check the PHP error log and run `php -l` on the failing file; confirm `pdo_mysql` is enabled.
- **Admin pages return 403/redirect** — confirm the logged-in user has `role = 'admin'`.
- **Emails not arriving** — configure SMTP; PHP `mail()` is often blocked or unreliable on shared hosting.
- **Avatar upload fails** — ensure `uploads/avatars` is writable and file permissions allow uploads.
- **Assets look stale** — the app sends no-store headers; do the same at any CDN/reverse proxy, or hard-refresh during development.

## Project status and roadmap

QuizVerse is actively developed but does not yet have a formal release/tag or a large automated test/CI setup. Core quizzes, modes, gamification, admin tools, i18n, and accessibility/UX work are in place; additional enhancements are being added incrementally.

Possible next areas include real-time multiplayer/rooms, adaptive difficulty, AI-assisted question generation, offline/PWA sync, deeper learning analytics, and classroom/assignment workflows. These are direction-setting ideas, not commitments.

## License

No `LICENSE` file is included in this repository. By default, all rights are reserved by the project owner, so you may not use, copy, modify, or distribute the code without permission.

If you are the project owner and want to make the project open source, add a license file (for example, MIT) and update this section. If you are using this project, contact the maintainer for permission before redistributing or modifying it.