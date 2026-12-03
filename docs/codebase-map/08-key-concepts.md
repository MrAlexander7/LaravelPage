# Key Concepts

These concepts explain how `Unix_system` is structured across Laravel's backend and the browser layer.

## 1. Shared Blade shell with `public/` static assets

**CONFIRMED**: All four pages extend `resources/views/layouts/app.blade.php:1-59`, which sets `<html lang="uk">`, highlights active navigation links with `request()->routeIs(...)`, and loads `public/styles/style.css` and `public/scripts/script.js` directly via `asset()`. Page-specific JavaScript uses `@push('scripts')` (only `pages/home.blade.php:132-134` pushes `public/scripts/fetch.js`). Laravel's Vite/Tailwind scaffold (`vite.config.js`, `resources/css/app.css`) is not wired into the views.

## 2. Direct CSS custom properties replacing legacy SCSS

**CONFIRMED**: `public/styles/style.css:1-932` is authored directly using `:root` CSS variables (`--bg-page: #f7f4ee`, `--accent: #9a3412`, `--font-sans`, `--font-mono`, lines `1-28`) and media queries at `900px`, `768px`, and `480px` (`lines 844-932`). The `public/styles/scss/` directory and `public/styles/style.css.map` are uncompiled leftovers from the earlier static site.

## 3. Decoupled FormRequest and reusable Validator

**CONFIRMED**: Contact validation separates HTTP request plumbing from domain rules:

- `StoreContactMessageRequest` (`app/Http/Requests/StoreContactMessageRequest.php:16-59`) trims `name`, `email`, `favorite_distro`, and `message` in `prepareForValidation()` before rules run, and hooks `withValidator()`.
- `ContactMessageValidator` (`app/Validators/ContactMessageValidator.php:11-120`) holds `ALLOWED_DISTROS` (10 options), rules (`email:rfc`, string bounds), Ukrainian messages, attribute names, and `attachAfterHooks()` (requiring at least 3 distinct Unicode letters via `/\p{L}/u` and `mb_strtolower`). Providing `make()` and `validate()` allows `tests/Unit/ContactMessageValidatorTest.php` to test the exact same rules without HTTP.

## 4. Service layer and Post-Redirect-Get (PRG) for contact messages

**CONFIRMED**: `ContactMessageController` (`app/Http/Controllers/ContactMessageController.php:14-42`) delegates Eloquent operations to `ContactMessageService` (`app/Services/ContactMessageService.php:13-42`). Storing a message persists it to SQLite `contact_messages` (including `$request->ip()`), flashes `submitted_message_id` and `status` into the session, and redirects to `GET /contact`. On the redirected GET, `ContactMessageController::index` validates the flashed ID (`is_int` or `ctype_digit`), renders `#submitted-result` once, and loads the 10 newest records via `latest('id')->limit(10)`.

## 5. Progressive client enhancement over server-rendered state

**CONFIRMED**: Client scripts enhance server output rather than replacing it:

- `PageController::home` (`app/Http/Controllers/PageController.php:29`) renders `$request->ip() ?? '127.0.0.1'` into `#ip-display`. `public/scripts/fetch.js:1-24` queries `https://api.ipify.org/?format=json` on `DOMContentLoaded` and updates `#ip-display` only when `response.ok` and `data.ip` are truthy, leaving the server fallback intact if offline.
- `public/scripts/script.js:1-69` runs menu binding on `DOMContentLoaded` (updating `aria-expanded` and `aria-label`) and guards all five style-panel functions against missing DOM nodes. `applyCustomCSS()` reuses a single `<style id="user-custom-style">` element with `textContent`. All DOM style state stays in browser memory and resets on reload.

## 6. Demo-only login validation vs. seeded `User` model

**CONFIRMED**: `pages/login.blade.php:20-52` submits email, password, and `@csrf` to `POST /login` (`PageController::loginAttempt` at `PageController.php:44-63`). The handler validates `email` (`required|email`) and `password` (`required|string|min:6`) and flashes `login_status` without querying `App\Models\User` or starting an authenticated session.

## 7. Windows SQLite extension wrapper (`php-local.cmd`)

**CONFIRMED**: `.env.example:23` sets `DB_CONNECTION=sqlite`. On Windows PHP installations without globally enabled SQLite extensions, `php-local.cmd:1-4` sets `PHP_INI_SCAN_DIR=%~dp0.php` so `.php/sqlite.ini:1-2` loads `pdo_sqlite` and `sqlite3` for Artisan commands, `artisan serve`, and PHPUnit tests.

## Follow one real request

Tracing a valid contact feedback submission from form submit to the refreshed SQLite-backed page:

```text
User submits #contact-form (resources/views/pages/contact.blade.php:58)
  -> POST /contact -> public/index.php:20 -> bootstrap/app.php:10 -> routes/web.php:10
  -> StoreContactMessageRequest::prepareForValidation() trims fields (StoreContactMessageRequest.php:16-30)
  -> ContactMessageValidator::rules() + attachAfterHooks() verify >= 3 distinct letters (ContactMessageValidator.php:27-93)
  -> ContactMessageController::store() (ContactMessageController.php:34-42)
  -> ContactMessageService::storeMessage() -> ContactMessage::query()->create() -> SQLite contact_messages (ContactMessageService.php:13-22)
  -> 302 redirect to route('contact.index') with flashed submitted_message_id and status
  -> GET /contact -> ContactMessageController::index() (ContactMessageController.php:18-32)
  -> ContactMessageService::findSubmittedMessage(id) + getLatestMessages(10)
  -> resources/views/pages/contact.blade.php renders .status-banner, #submitted-result, and 10 .latest-message-item rows
```
