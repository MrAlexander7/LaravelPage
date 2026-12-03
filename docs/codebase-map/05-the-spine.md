# The Spine

These 12 entries cover the working core of `Unix_system`. Reading them explains every HTTP route, Blade view, validation rule, SQLite model, browser enhancement, and local runtime wrapper.

## 1. `routes/web.php` (`routes/web.php:1-12`)

- **Responsibility**: Declares all six web routes (`GET /`, `GET /about`, `GET /contact`, `POST /contact`, `GET /login`, `POST /login`) and their route names.
- **Why it matters**: Defines the entire HTTP surface of the application in 12 lines.
- **What it connects to**: `bootstrap/app.php:10`, `PageController`, and `ContactMessageController`.
- **Understand before reading**: Every route sits inside Laravel's default `web` middleware group (sessions, cookies, CSRF verification).

## 2. `app/Http/Controllers/PageController.php` (`app/Http/Controllers/PageController.php:1-64`)

- **Responsibility**: Serves the Home, About, and Login views, supplies the 8-item distribution list and `$clientIp` fallback on `/`, and validates demo login submissions on `POST /login`.
- **Why it matters**: Owns all non-contact pages and shows that login validation is demo-only without database authentication.
- **What it connects to**: `pages/home.blade.php`, `pages/about.blade.php`, `pages/login.blade.php`, and session flash (`login_status`).
- **Understand before reading**: `loginAttempt` validates `email` and `password` inline rather than using a FormRequest or `Auth::attempt()`.

## 3. `app/Http/Controllers/ContactMessageController.php` (`app/Http/Controllers/ContactMessageController.php:1-43`)

- **Responsibility**: Loads the contact page (flashed `submitted_message_id` record plus the 10 newest messages) and handles `POST /contact` using Post-Redirect-Get.
- **Why it matters**: Coordinates user feedback submissions and guards session ID lookups before querying the database.
- **What it connects to**: `StoreContactMessageRequest`, `ContactMessageValidator::ALLOWED_DISTROS`, `ContactMessageService`, and `pages/contact.blade.php`.
- **Understand before reading**: `index()` checks `is_int` or `ctype_digit` on `submitted_message_id` before casting to `int`.

## 4. `app/Http/Requests/StoreContactMessageRequest.php` (`app/Http/Requests/StoreContactMessageRequest.php:1-60`)

- **Responsibility**: Authorizes contact submissions, trims incoming string fields in `prepareForValidation()`, and forwards rules, messages, attributes, and `after` hooks to `ContactMessageValidator`.
- **Why it matters**: Ensures leading and trailing whitespace is stripped before length checks (`min:2`, `min:10`) run.
- **What it connects to**: `ContactMessageController::store` and `ContactMessageValidator`.
- **Understand before reading**: Validation logic itself is not duplicated here; this class adapts HTTP `FormRequest` hooks to `ContactMessageValidator`.

## 5. `app/Validators/ContactMessageValidator.php` (`app/Validators/ContactMessageValidator.php:1-120`)

- **Responsibility**: Centralizes `ALLOWED_DISTROS` (10 options), field rules, Ukrainian error messages, attribute names, and the Unicode distinct-letter check (`>= 3` distinct letters via `/\p{L}/u`).
- **Why it matters**: Acts as the single source of truth for contact validation across both HTTP requests and unit tests (`ContactMessageValidator::make` / `validate`).
- **What it connects to**: `StoreContactMessageRequest`, `ContactMessageController`, and `tests/Unit/ContactMessageValidatorTest.php`.
- **Understand before reading**: `attachAfterHooks()` skips its letter-diversity check when `message` already failed basic rules, avoiding redundant errors on short or missing text.

## 6. `app/Services/ContactMessageService.php` (`app/Services/ContactMessageService.php:1-43`) and `app/Models/ContactMessage.php` (`app/Models/ContactMessage.php:1-28`)

- **Responsibility**: Encapsulate `ContactMessage` persistence (`storeMessage`), recent message listing (`getLatestMessages(10)` ordered by `latest('id')`), and single-row lookup (`findSubmittedMessage`), backed by `$fillable` mass-assignment attributes.
- **Why it matters**: Separates Eloquent queries from HTTP controller logic and records `$request->ip()` on stored feedback.
- **What it connects to**: `ContactMessageController`, `DatabaseSeeder`, and SQLite table `contact_messages`.
- **Understand before reading**: Listing orders by `id` descending (`latest('id')`), not `created_at`, so same-second inserts remain deterministic.

## 7. `database/migrations/2026_11_30_000001_create_contact_messages_table.php` (`1-34`) and `database/seeders/DatabaseSeeder.php` (`1-63`)

- **Responsibility**: Define the `contact_messages` schema (`name`, `email`, `favorite_distro`, `message`, `ip_address`, timestamps, `created_at` index) and idempotently seed a test user plus four Ukrainian sample messages when the table is empty.
- **Why it matters**: Defines column length limits (`100`, `150`, `60`, `45`) that align with validator rules and populates realistic initial records.
- **What it connects to**: `ContactMessage`, `User`, and `database/database.sqlite`.
- **Understand before reading**: `DatabaseSeeder` checks `ContactMessage::query()->count() === 0` before inserting sample rows, so re-seeding never duplicates data.

## 8. `resources/views/layouts/app.blade.php` (`resources/views/layouts/app.blade.php:1-59`)

- **Responsibility**: Shared HTML5 shell (`lang="uk"`) providing the `<header>` navigation bar with active-route classes (`request()->routeIs(...)`), `.burger-menu`, `.site-body`, sticky `.footer` (`date('Y')`), `public/styles/style.css`, and `public/scripts/script.js`.
- **Why it matters**: Eliminates duplicated chrome across all four pages and defines `@stack('styles')` and `@stack('scripts')` extension points.
- **What it connects to**: All four views in `resources/views/pages/`, `public/styles/style.css`, `public/scripts/script.js`, and `public/images/OIP (4).jpg`.
- **Understand before reading**: It does not use `@vite`; assets come directly from `public/` via `asset()`.

## 9. `resources/views/pages/home.blade.php` (`1-134`) and `resources/views/pages/contact.blade.php` (`1-144`)

- **Responsibility**: Render the main educational content, distribution catalog, style controls, and IP widget (`home.blade.php`), and the feedback submission form, flashed `#submitted-result` card, and 10 newest messages (`contact.blade.php`).
- **Why it matters**: Together with `about.blade.php` (`1-27`) and `login.blade.php` (`1-55`), these templates carry the user-facing markup, CSRF tokens, `old()` state, and `@error` rendering.
- **What it connects to**: `PageController`, `ContactMessageController`, `public/styles/style.css`, and `public/scripts/{script,fetch}.js`.
- **Understand before reading**: `home.blade.php:5-16` maintains its own `$distroMeta` lookup table (`family`, `year`) alongside `PageController::$systems`.

## 10. `public/scripts/script.js` (`1-69`) and `public/scripts/fetch.js` (`1-24`)

- **Responsibility**: Handle the mobile menu toggle with ARIA attributes, live DOM style controls on `article.Main` and `#user-custom-style` (`script.js`), and the optional Ipify lookup updating `#ip-display` (`fetch.js`).
- **Why it matters**: Implements all interactive browser behavior while guarding against missing DOM elements and external API failures.
- **What it connects to**: `layouts/app.blade.php:56` (`script.js`), `pages/home.blade.php:132-134` (`fetch.js`), and `https://api.ipify.org/?format=json`.
- **Understand before reading**: `applyCustomCSS()` updates a single `<style id="user-custom-style">` via `textContent`, and `fetch.js` leaves the server-rendered `$clientIp` intact when Ipify fails.

## 11. `public/styles/style.css` (`public/styles/style.css:1-932`)

- **Responsibility**: Complete custom stylesheet defining design tokens (`:root`), warm-paper surface cards, catalog grid, forms, status banners, sticky footer, and responsive rules (`900px`, `768px`, `480px`).
- **Why it matters**: Sole stylesheet loaded at runtime; supersedes both Bootstrap CDN and `public/styles/scss/`.
- **What it connects to**: `layouts/app.blade.php:8` and every class across `pages/*.blade.php`.
- **Understand before reading**: `public/styles/scss/` and `public/styles/style.css.map` are legacy artifacts and no longer compile into this file.

## 12. `php-local.cmd` (`1-4`), `.php/sqlite.ini` (`1-2`), and `tests/` (`Unit/` and `Feature/`)

- **Responsibility**: Enable SQLite PDO extensions for PHP CLI on Windows (`PHP_INI_SCAN_DIR`) and verify validator rules, pages, login demo flow, and contact persistence across 13 automated tests (`ContactMessageValidatorTest`, `PagesTest`, `ContactMessageFlowTest`).
- **Why it matters**: Running `php-local.cmd artisan test` verifies the whole stack against SQLite `:memory:`.
- **What it connects to**: `phpunit.xml:1-36`, `composer.json:47-50`, and the application controllers, validators, and views.
- **Understand before reading**: `composer.json` requires PHP `^8.3` and Laravel `^13.17`, while `.env.example` defaults to `APP_LOCALE=uk`, `DB_CONNECTION=sqlite`, and `SESSION_DRIVER=file`.
