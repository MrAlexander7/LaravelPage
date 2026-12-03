# Flow 5 — Contact Message Submission

Archetype strategy: Full-stack application (follow the browser form interaction in `pages/contact.blade.php` across `POST /contact` through request trimming, custom Unicode validation, SQLite persistence, and the Post-Redirect-Get refresh of `GET /contact`). Diagram: [contact-message-submission.mmd](./contact-message-submission.mmd)

```mermaid
sequenceDiagram
    actor User
    participant Browser
    participant Router as "routes/web.php"
    participant FormReq as "StoreContactMessageRequest"
    participant Validator as "ContactMessageValidator"
    participant Controller as "ContactMessageController"
    participant Service as "ContactMessageService"
    participant SQLite as "SQLite (contact_messages)"
    participant Session as "Laravel Session"
    participant View as "pages/contact.blade.php"

    User->>Router: GET /contact
    Router->>Controller: ContactMessageController::index(request)
    Controller->>Session: read flashed submitted_message_id
    Controller->>Service: findSubmittedMessage(id) and getLatestMessages(10)
    Service->>SQLite: SELECT by id + SELECT latest('id') LIMIT 10
    Controller-->>View: render #contact-form + #latest-messages-list
    User->>Router: POST /contact (name, email, favorite_distro, message, _token)
    Router->>FormReq: prepareForValidation() trims string fields
    FormReq->>Validator: rules() + attachAfterHooks() (>= 3 distinct letters)
    alt Validation fails
        Validator-->>Browser: 302 redirect back with @error bag + old() inputs
    else Validation passes
        Router->>Controller: ContactMessageController::store(request)
        Controller->>Service: storeMessage(validated, request->ip())
        Service->>SQLite: INSERT INTO contact_messages
        SQLite-->>Service: persisted ContactMessage (id)
        Controller->>Session: flash submitted_message_id and status
        Controller-->>Browser: 302 redirect to route('contact.index')
        Browser->>Router: GET /contact (PRG)
        Router->>Controller: ContactMessageController::index(request)
        Controller->>Service: findSubmittedMessage(id) + getLatestMessages(10)
        Controller-->>View: render .status-banner, #submitted-result, 10 .latest-message-item
    end
```

## Trigger

- Visiting `GET /contact` (`routes/web.php:9`) or clicking `Контакти` in the shared navbar (`resources/views/layouts/app.blade.php:38`).
- Submitting `<form id="contact-form" method="POST" action="{{ route('contact.store') }}">` (`resources/views/pages/contact.blade.php:58-118`).

## Path — [CONFIRMED unless labelled]

1. `GET /contact` invokes `ContactMessageController::index` (`app/Http/Controllers/ContactMessageController.php:18-32`).
2. `index` reads `submitted_message_id` from the session (`ContactMessageController.php:20`) and accepts it only if `is_int($submittedId)` or `(is_string($submittedId) && ctype_digit($submittedId))` (`ContactMessageController.php:21-25`). It passes `allowedDistros` (`ContactMessageValidator::ALLOWED_DISTROS`, 10 items), `submittedMessage` (`findSubmittedMessage`), and `latestMessages` (`getLatestMessages(10)`) to `resources/views/pages/contact.blade.php`.
3. When the user submits `#contact-form`, `POST /contact` (`routes/web.php:10`) resolves `StoreContactMessageRequest` (`app/Http/Requests/StoreContactMessageRequest.php:9-60`).
4. `StoreContactMessageRequest::authorize()` returns `true` (`StoreContactMessageRequest.php:11-14`), and `prepareForValidation()` trims string inputs for `name`, `email`, `favorite_distro`, and `message` (`StoreContactMessageRequest.php:16-30`).
5. `StoreContactMessageRequest` delegates `rules()`, `messages()`, `attributes()`, and `withValidator()` to `ContactMessageValidator` (`app/Validators/ContactMessageValidator.php:27-93`):
   - `name`: `required`, `string`, `min:2`, `max:100`
   - `email`: `required`, `string`, `email:rfc`, `max:150`
   - `favorite_distro`: `required`, `string`, `Rule::in(ALLOWED_DISTROS)` (10 values: `Debian`, `Ubuntu`, `Arch Linux`, `Fedora`, `Manjaro`, `openSUSE`, `CentOS`, `Red Hat Enterprise Linux`, `FreeBSD`, `Інший`)
   - `message`: `required`, `string`, `min:10`, `max:1000`
   - `attachAfterHooks()` (`ContactMessageValidator.php:68-93`): skips if `message` already failed basic rules or is not a string, extracts Unicode letters via `preg_match_all('/\p{L}/u', ...)`, lowercases via `mb_strtolower(..., 'UTF-8')`, deduplicates, and adds an error on `message` if fewer than 3 distinct letters are present.
6. If validation passes, `ContactMessageController::store` (`ContactMessageController.php:34-42`) passes `$request->validated()` and `$request->ip()` to `ContactMessageService::storeMessage` (`app/Services/ContactMessageService.php:13-22`).
7. `storeMessage` executes `ContactMessage::query()->create(...)`, inserting a row into SQLite table `contact_messages` (`database/migrations/2026_11_30_000001_create_contact_messages_table.php:14-24`).
8. `ContactMessageController::store` returns a 302 PRG redirect to `route('contact.index')`, flashing `submitted_message_id` (`$message->id`) and `status` (`'Повідомлення збережено.'`) (`ContactMessageController.php:38-41`).
9. The browser follows `GET /contact`. `pages/contact.blade.php` renders `.status-banner` (`contact.blade.php:15-19`), the `#submitted-result` summary card showing author, email, distro, optional IP, `created_at` (`d.m.Y H:i`), and message text (`contact.blade.php:21-52`), and the 10 newest messages ordered by `latest('id')->limit(10)` inside `#latest-messages-list` (`contact.blade.php:125-141`).

## Data touched

| Value | Where it is stored | Which flow writes it |
| --- | --- | --- |
| `name`, `email`, `favorite_distro`, `message`, `ip_address`, `created_at`, `updated_at` | SQLite table `contact_messages` (`database/database.sqlite` in app, `:memory:` in tests) | `ContactMessageService::storeMessage` (`app/Services/ContactMessageService.php:13-22`) and `DatabaseSeeder` (`database/seeders/DatabaseSeeder.php:26-61`) |
| `submitted_message_id`, `status`, `_old_input`, validation errors | Laravel session flash store (`SESSION_DRIVER=file` per `.env.example:30`) | `ContactMessageController::store` (`ContactMessageController.php:40-41`) and Laravel validation handler |

## Failure modes — [CONFIRMED from code, not observed]

| Failure | What the code does | What the user sees |
| --- | --- | --- |
| Any field fails rules (`name` < 2, invalid `email:rfc`, unknown `favorite_distro`, `message` < 10 or > 1000) | `StoreContactMessageRequest` throws `ValidationException`; no SQLite insert occurs | Redirect back to `/contact` with `.form-error` messages and `old()` values preserved (`contact.blade.php:67-115`) |
| Message has >= 10 characters but < 3 distinct letters (e.g. `!!!!!!!!!!!!` or `aaaaaaaaaaaa`) | `ContactMessageValidator::attachAfterHooks` adds `'message'` error (`ContactMessageValidator.php:86-91`); earlier `message` error short-circuits the hook (`lines 71-73`) | Redirect back with `'Повідомлення має містити змістовний текст (щонайменше 3 різні літери).'` |
| Missing or invalid `submitted_message_id` in session (e.g. non-numeric string or deleted row) | `ctype_digit` check returns `null` (`ContactMessageController.php:22-25`), or `find($id)` returns `null` (`ContactMessageService.php:41`) | `#submitted-result` is omitted cleanly (`@if ($submittedMessage)` at `contact.blade.php:21`) |
| Empty `contact_messages` table | `getLatestMessages(10)` returns empty `Collection` (`ContactMessageService.php:27-33`) | `#latest-messages-list` displays `'Повідомлень поки що немає.'` (`contact.blade.php:127`) |
| Missing `pdo_sqlite` / `sqlite3` PHP extensions on Windows | Laravel PDO connection throws `QueryException` / driver error unless invoked via `php-local.cmd` (`.php/sqlite.ini:1-2`) | HTTP 500 error page (when `APP_DEBUG=true`, stack trace shown) |
| Missing CSRF token | `VerifyCsrfToken` middleware rejects `POST /contact` | HTTP 419 Page Expired |

## What is NOT in this flow

- **Email delivery or notifications**: Despite `MAIL_MAILER=log` in `.env.example:50`, submitting `#contact-form` only writes to SQLite and does not send mail or queue jobs (`mailto:admin@unix-system.local` on `contact.blade.php:12` is a static link).
- **Rate limiting, CAPTCHA, or moderation**: `routes/web.php:10` applies standard `web` middleware without throttle limits, and all persisted messages appear immediately in `#latest-messages-list`.
- **Edit, delete, or pagination**: `ContactMessageService::getLatestMessages(10)` returns a fixed window of 10 rows ordered by `id` descending; older rows stay in SQLite with no UI to browse them.

## Observations — [INFERRED, not verified at runtime]

- `getLatestMessages(10)` orders by `latest('id')` (`ContactMessageService.php:30`) while the table migration adds an index on `created_at` (`2026_11_30_000001_create_contact_messages_table.php:23`), not `id` (though `id` is already the SQLite integer primary key). Ordering by `id` avoids tie-breaking ambiguity when multiple rows are inserted within the same second by seeders or tests.
- `submitted_message_id` is flashed once on redirect (`->with(...)` in `ContactMessageController.php:40`), so reloading `/contact` a second time drops `#submitted-result` while keeping the entry visible inside `#latest-messages-list`.

## Where the trace stops

The trace completes inside Laravel's request/validation/service/Eloquent layers, SQLite persistence, and `pages/contact.blade.php`.
