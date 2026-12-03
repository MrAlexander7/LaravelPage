# Flow 4 — Login Form Demo Validation

Archetype strategy: Full-stack application (start from the login form in `resources/views/pages/login.blade.php` and trace the `POST /login` request through `routes/web.php` to `PageController::loginAttempt`, session flashing, and redirect rendering). Diagram: [login-form.mmd](./login-form.mmd)

```mermaid
sequenceDiagram
    actor User
    participant Browser
    participant Router as "routes/web.php"
    participant Controller as "PageController"
    participant Session as "Laravel Session"
    participant View as "pages/login.blade.php"

    User->>Router: GET /login
    Router->>Controller: PageController::login()
    Controller-->>View: render login form + CSRF token
    User->>Router: POST /login (email, password, _token)
    Router->>Controller: PageController::loginAttempt(request)
    alt Validation passes (email, password min 6)
        Controller->>Session: flash login_status demo message
        Controller-->>Browser: 302 redirect to route('login')
        Browser->>Router: GET /login
        Router->>Controller: PageController::login()
        Controller-->>View: render .status-banner with login_status
    else Validation fails or missing CSRF
        Controller-->>Browser: 302 redirect back with errors + old email (or 419)
        Browser->>View: render @error messages under inputs
    end
```

## Trigger

- User navigates to `GET /login` (`routes/web.php:11`) or clicks `Вхід` in `resources/views/layouts/app.blade.php:39`.
- User submits `<form action="{{ route('login.attempt') }}" method="POST">` (`resources/views/pages/login.blade.php:20-52`).

## Path — [CONFIRMED unless labelled]

1. `GET /login` resolves to `PageController::login` (`app/Http/Controllers/PageController.php:39-42`), returning `resources/views/pages/login.blade.php`.
2. `login.blade.php:1-55` extends `layouts/app.blade.php` (no Bootstrap CDN; styled via `public/styles/style.css:791-810`) and renders the `AUTH(1)` card, an optional `session('login_status')` banner (`login.blade.php:14-18`), a `@csrf` hidden field (`login.blade.php:21`), `email` (`value="{{ old('email') }}"`, `required`, lines `24-31`), and `password` (`required`, lines `39-45`).
3. Submitting the form sends `POST /login` (`routes/web.php:12`) to `PageController::loginAttempt` (`app/Http/Controllers/PageController.php:44-63`).
4. `loginAttempt` runs `$request->validate(...)` (`PageController.php:46-58`) with:
   - `email`: `['required', 'email']`
   - `password`: `['required', 'string', 'min:6']`
   - Five Ukrainian validation error messages (`PageController.php:51-57`).
5. If validation fails, Laravel throws `ValidationException`, flashes errors and old input to the session, and redirects back to `/login`, where `@error('email')` and `@error('password')` (`login.blade.php:32-34,46-48`) display `.form-error` text and `old('email')` repopulates `#email` (password is never repopulated).
6. If validation succeeds, `loginAttempt` redirects to `route('login')` (`PageController.php:60-62`) with flashed `login_status`: `'Дані форми перевірено. Авторизація працює у демонстраційному режимі для ' . $validated['email'] . '.'`.
7. The redirected `GET /login` renders `.status-banner` (`login.blade.php:14-18`) containing that message.

## Data touched

| Value | Where it is stored | Which flow writes it |
| --- | --- | --- |
| `email` and `password` POST payload | Request body; `old('email')` flashed to session on validation error | Browser form submit and Laravel `ValidationException` handler |
| `login_status` confirmation string | Laravel session flash (`SESSION_DRIVER=file` per `.env.example:30`) | `PageController::loginAttempt` (`PageController.php:62`) |

No credentials are checked against the `users` table, written to SQLite, or stored in `Auth` session state.

## Failure modes — [CONFIRMED from code, not observed]

| Failure | What the code does | What the user sees |
| --- | --- | --- |
| Empty fields or invalid email / password shorter than 6 chars | Browser HTML5 `required` / `type="email"` blocks submit interactively; server-side `$request->validate` (`PageController.php:46-58`) flashes Ukrainian error messages on direct POST | Redirect to `/login` with `.form-error` text below invalid fields |
| Missing or expired CSRF `_token` | Laravel `VerifyCsrfToken` middleware rejects the request | HTTP 419 Page Expired response |
| Submitting credentials of a seeded `User` (e.g. `test@example.com`) vs any fake email | `loginAttempt` never queries `App\Models\User` or checks password hashes (`PageController.php:44-63`) | Both return the exact same demo `login_status` banner |

## What is NOT in this flow

- **Real authentication or session login**: `Auth::attempt()`, `Hash::check()`, `App\Models\User` queries, and authenticated user sessions are absent.
- **Password reset or registration**: No password reset route or `"Забули пароль?"` link exists in `pages/login.blade.php` or `routes/web.php`.
- **Bootstrap CDN assets**: `pages/login.blade.php` uses `public/styles/style.css` instead of jsDelivr Bootstrap from the static prototype.
- **Separate FormRequest class**: Unlike contact submission (`StoreContactMessageRequest`), login validation stays inline in `PageController::loginAttempt`.

## Observations — [INFERRED, not verified at runtime]

- `login.blade.php:12` states `"Демонстраційна форма перевірки облікових даних"`, matching `PageController::loginAttempt`'s behavior. Any future transition to real authentication would replace lines `60-62` with `Auth::attempt()` against the existing `users` table (`database/migrations/0001_01_01_000000_create_users_table.php:14-22`).

## Where the trace stops

The trace ends inside `PageController::loginAttempt` (`app/Http/Controllers/PageController.php:44-63`) and `resources/views/pages/login.blade.php:1-55`. `Auth` guard internals are not invoked on this path.
