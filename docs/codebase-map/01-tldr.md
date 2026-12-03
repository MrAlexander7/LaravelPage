# TL;DR

**Unix_system** is a Ukrainian-language educational web application about Unix and Linux systems, built on Laravel 13 with Blade server-side rendering, SQLite persistence for contact messages, custom vanilla CSS, and small browser scripts.

## Repository archetype

**CONFIRMED**: Full-stack Laravel 13 web application with Blade SSR, SQLite persistence, and vanilla JS enhancements.

Evidence supporting this classification:

- `composer.json:8-11` requires PHP `^8.3` and `laravel/framework` `^13.17`.
- `public/index.php:18-20` and `bootstrap/app.php:8-21` boot the Laravel HTTP kernel and load `routes/web.php:1-12`, which serves four GET pages (`/`, `/about`, `/contact`, `/login`) and two POST handlers (`/contact`, `/login`).
- `resources/views/layouts/app.blade.php:1-59` renders a shared `<html lang="uk">` shell for four Blade templates (`pages/home`, `pages/about`, `pages/contact`, `pages/login`) using static assets in `public/styles/style.css` and `public/scripts/`.
- `app/Http/Controllers/ContactMessageController.php:12-43`, `app/Services/ContactMessageService.php:8-43`, and `app/Models/ContactMessage.php:7-28` persist feedback submissions to the `contact_messages` SQLite table defined in `database/migrations/2026_11_30_000001_create_contact_messages_table.php:12-25`.
- Client-side JavaScript (`public/scripts/script.js:1-69`, `public/scripts/fetch.js:1-24`) handles the mobile menu toggle, live article style controls, and an asynchronous IP update via `https://api.ipify.org/?format=json`.

Because requests start in browser interactions, cross the HTTP boundary into Laravel controllers and SQLite, and return rendered HTML or redirects, the data flows combine frontend DOM tracing with backend request lifecycle tracing.

## Major domains

- **Public pages and layout** (`routes/web.php:7-11`, `PageController.php:11-42`, `layouts/app.blade.php`, `pages/{home,about,login}.blade.php`): Home page with the 8-distro catalog and Unix history article, About page, and demo login page.
- **Contact feedback pipeline** (`ContactMessageController.php`, `StoreContactMessageRequest.php`, `ContactMessageValidator.php`, `ContactMessageService.php`, `ContactMessage.php`, `pages/contact.blade.php`): Validation, trimming, anti-spam distinct-letter check, SQLite storage, and Post-Redirect-Get rendering of the submitted item plus the 10 newest messages.
- **Demo authentication form** (`PageController.php:39-63`, `pages/login.blade.php:1-55`): Validates `email` and `password` (`min:6`) and flashes a demo status message without querying `users` or creating an authenticated session.
- **Browser UI enhancements and styling** (`public/styles/style.css:1-932`, `public/scripts/script.js:1-69`, `public/scripts/fetch.js:1-24`): Warm-paper editorial CSS with responsive breakpoints (`900px`, `768px`, `480px`), mobile burger menu, article style controls, and progressive IP lookup over a server-rendered `$clientIp` fallback.
- **Windows PHP wrapper and tests** (`php-local.cmd:1-4`, `.php/sqlite.ini:1-2`, `phpunit.xml:1-36`, `tests/Unit/`, `tests/Feature/`): `php-local.cmd` sets `PHP_INI_SCAN_DIR` to load `pdo_sqlite` and `sqlite3`, enabling Artisan and the 13 PHPUnit tests on machines where SQLite extensions are not enabled globally.

## Main entry points

- `public/index.php:1-20`: HTTP entry point for web requests.
- `artisan:1-18` (invoked via `php-local.cmd` on Windows when local SQLite `.ini` is needed): CLI entry point for migrations, seeding, dev server, and tests.
- `routes/web.php:1-12`: Maps `/`, `/about`, `/contact` (GET/POST), and `/login` (GET/POST).
- `bootstrap/app.php:8-21`: Registers web routes, console routes, `/up` health check, and JSON exception rules.

## Primary data stores

- **SQLite database** (`.env.example:23`, `config/database.php:35-45`, `database/database.sqlite` on disk): Stores `contact_messages` (`2026_11_30_000001_create_contact_messages_table.php`), plus Laravel's default `users`, `password_reset_tokens`, `sessions`, `cache`, and `jobs` tables (`0001_01_01_000000..000002`). Tests use in-memory `:memory:` SQLite (`phpunit.xml:26-27`).
- **Session store**: `.env.example:30` sets `SESSION_DRIVER=file` (while `config/session.php:21` falls back to `'database'`, and `phpunit.xml:31` sets `'array'`). Sessions carry CSRF tokens, validation errors, `old()` input, `status`, `login_status`, and `submitted_message_id`.
- **Browser DOM state**: Style panel tweaks (`article.Main` inline styles, `#user-custom-style` in `document.head`, `.navbar.open`) live only in browser memory and reset on reload.

## Important external services

- **Ipify API** (`https://api.ipify.org/?format=json` in `public/scripts/fetch.js:7`): Optional browser-side lookup that replaces the server-rendered `$clientIp` inside `#ip-display` when reachable.
- **External Linux distribution sites** (`PageController.php:14-24`): Outbound links for all eight catalog items (`Manjaro`, `Ubuntu`, `Arch Linux`, `Debian`, `Fedora`, `openSUSE`, `CentOS`, `Red Hat Enterprise Linux`).

## Architectural observations and complexity

- **Local PHP SQLite wrapper**: `.php/sqlite.ini:1-2` enables `pdo_sqlite` and `sqlite3` through `php-local.cmd:3` (`PHP_INI_SCAN_DIR=%~dp0.php`). Running bare `php artisan` on a Windows environment without global SQLite extensions fails unless `php-local.cmd` is used.
- **Unused Vite/Tailwind scaffold and legacy SCSS**: `package.json:5-15`, `vite.config.js:1-24`, `resources/css/app.css:1-9`, and `resources/js/app.js:1` sit beside the active application, while `resources/views/layouts/app.blade.php:8,56` loads hand-authored `public/styles/style.css` and `public/scripts/script.js` directly without `@vite`. The older `public/styles/scss/` partials and `public/styles/style.css.map` from the static prototype remain on disk and are no longer compiled into `public/styles/style.css`.
- **Standalone validator reuse**: `ContactMessageValidator` (`app/Validators/ContactMessageValidator.php:9-120`) holds rules, Ukrainian messages, attribute labels, and the 3-distinct-letter `after` hook so both `StoreContactMessageRequest` (`app/Http/Requests/StoreContactMessageRequest.php:35-59`) and unit tests (`tests/Unit/ContactMessageValidatorTest.php:24-75`) share identical logic.
- **Demo-only authentication**: `PageController::loginAttempt` (`app/Http/Controllers/PageController.php:44-63`) validates input format and redirects with a status banner, leaving `App\Models\User` (`app/Models/User.php:15-32`) wired only to `DatabaseSeeder` (`database/seeders/DatabaseSeeder.php:19-24`).

## If you remember only 5 things

1. Requests enter through `public/index.php` and `routes/web.php` into two controllers: `PageController` (home, about, demo login) and `ContactMessageController` (contact page and submissions).
2. Contact validation lives in `ContactMessageValidator` (delegated from `StoreContactMessageRequest`), enforcing field trimming, `ALLOWED_DISTROS`, and at least 3 distinct Unicode letters in the message body.
3. Valid contact submissions write to SQLite `contact_messages` via `ContactMessageService` and redirect with flashed `submitted_message_id` and `status` (PRG pattern), displaying `#submitted-result` above the 10 newest messages.
4. All four pages share `resources/views/layouts/app.blade.php`, `public/styles/style.css` (932 lines, no SCSS build step), and `public/scripts/script.js`; `home.blade.php` pushes `public/scripts/fetch.js` for the Ipify IP update.
5. On Windows, use `php-local.cmd` when running `artisan` or PHPUnit so `.php/sqlite.ini` loads `pdo_sqlite` and `sqlite3`.
