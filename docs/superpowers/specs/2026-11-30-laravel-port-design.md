# Design Spec: Porting `Unix_system` to Laravel (Option 1 + SQLite + UI Redesign)

- **Date**: 2026-11-30
- **Base Repo**: `d:\Project\HTMLPage` (`Unix_system`)
- **Database**: SQLite (`database/database.sqlite`, `SESSION_DRIVER=file`, `CACHE_STORE=file`)
- **Local PHP wrapper**: `php-local.cmd` (`php.exe` with `-d extension_dir=... -d extension=pdo_sqlite -d extension=sqlite3`)

## Goals
1. Port all 4 existing static pages (`index.html`, `about.html`, `contact.html`, `login.html`) into Laravel Blade views sharing `resources/views/layouts/app.blade.php` and clean named routes (`home`, `about`, `contact.index`, `contact.store`, `login`, `login.attempt`).
2. Fix legacy bugs uncovered in `docs/codebase-map/`:
   - Broken root-relative favicon path (`/images/OIP%20(4).jpg`) -> `asset('images/OIP (4).jpg')`.
   - Missing external links `#` on Fedora, openSUSE, CentOS, Red Hat Enterprise Linux.
   - Mixed Russian/Ukrainian and `...`-truncated paragraphs in `index.html` -> complete, natural Ukrainian prose (`humanizer`).
   - `applyCustomCSS()` injecting raw `<style>` via `innerHTML` on every `input` -> update one `<style id="user-custom-style">` via `textContent` and guard null DOM selectors.
   - Synchronous `fetch.js` in `<head>` -> defer to `DOMContentLoaded` with server `$clientIp` fallback.
3. Implement a clean, tested Laravel vertical slice for **Contact / Feedback Messages** (`/contact`):
   - **Route**: `GET /contact` (`contact.index`), `POST /contact` (`contact.store`)
   - **Controller**: `App\Http\Controllers\ContactMessageController` (`index`, `store`)
   - **Validator**: `App\Validators\ContactMessageValidator` (rules, `ALLOWED_DISTROS`, Ukrainian messages/attributes, and `after()` hook rejecting symbol/keyboard-mash messages lacking at least 3 distinct Unicode letters)
   - **FormRequest**: `App\Http\Requests\StoreContactMessageRequest` (trims inputs in `prepareForValidation()` and delegates rules/messages/attributes/withValidator to `ContactMessageValidator`)
   - **Service**: `App\Services\ContactMessageService` (`storeMessage`, `getLatestMessages(int $limit = 10)`, `findSubmittedMessage(?int $id)`)
   - **Model & Table**: `App\Models\ContactMessage` backed by `contact_messages`
   - **Migration**: `2026_11_30_000001_create_contact_messages_table.php` (`id`, `name`, `email`, `favorite_distro`, `message`, `ip_address`, `timestamps`, `index('created_at')`)
   - **Result & Feed**: Submitting `/contact` redirects with flashed `submitted_message_id` and renders:
     1. `#submitted-result` showing the newly created record's saved fields (`#id`, `name`, `email`, `favorite_distro`, `message`, `ip_address`, `created_at`).
     2. `#latest-messages-list` showing the 10 most recent records (`.latest-message-item`) ordered newest-first (`latest('id')`).
4. Apply a cohesive `unslop` 9-pass UI redesign (`feat/unslop-ui-redesign`) preserving all test hooks (`#contact-form`, `#submitted-result`, `#latest-messages-list`, `.latest-message-item`, style panel controls, `#ip-display`).
