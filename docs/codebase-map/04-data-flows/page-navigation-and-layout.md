# Flow 1 — Page Navigation and Responsive Layout

Archetype strategy: Full-stack application (follow the HTTP request through `routes/web.php`, controllers, and Blade layout composition, then trace CSS responsive breakpoints and `DOMContentLoaded` menu wiring in the browser). Diagram: [page-navigation-and-layout.mmd](./page-navigation-and-layout.mmd)

```mermaid
flowchart TD
    NavClick["User requests route (/, /about, /contact, /login)"]
    Router["routes/web.php dispatches controller"]
    Controller["PageController or ContactMessageController"]
    Layout["layouts/app.blade.php + page view"]
    LoadCSS["Browser loads public/styles/style.css"]
    LoadJS["Browser loads public/scripts/script.js at body end"]
    DOMReady["DOMContentLoaded wires .burger-menu"]
    MediaCheck{"Viewport width <= 768px?"}
    DesktopView["Desktop layout (inline .nav-links, burger hidden)"]
    MobileView["Mobile layout (.nav-links hidden, .burger-menu visible)"]
    BurgerClick["User clicks .burger-menu"]
    ToggleOpen["Toggle .navbar.open + update aria-expanded and aria-label"]

    NavClick --> Router
    Router --> Controller
    Controller --> Layout
    Layout --> LoadCSS
    Layout --> LoadJS
    LoadJS --> DOMReady
    LoadCSS --> MediaCheck
    MediaCheck -->|"No"| DesktopView
    MediaCheck -->|"Yes"| MobileView
    DOMReady --> BurgerClick
    BurgerClick --> ToggleOpen
```

## Trigger

- A browser GET request to `/`, `/about`, `/contact`, or `/login` (`routes/web.php:7-11`), or clicking any link in `<div class="nav-links" id="primary-nav">` (`resources/views/layouts/app.blade.php:35-40`).
- Clicking `<button type="button" class="burger-menu">` when the viewport width is `768px` or narrower (`resources/views/layouts/app.blade.php:24-34`, `public/styles/style.css:864-896`).

## Path — [CONFIRMED unless labelled]

1. `public/index.php:18-20` passes the incoming `Request` to `bootstrap/app.php:8-21`, which routes GET requests via `routes/web.php:7-11` to `PageController::home`, `PageController::about`, `ContactMessageController::index`, or `PageController::login`.
2. Each page Blade template extends `resources/views/layouts/app.blade.php:1-59` (`<html lang="uk">`).
3. `layouts/app.blade.php:7-9` links `asset('images/OIP (4).jpg')` as the favicon and `asset('styles/style.css')` as the single shared stylesheet, plus `@stack('styles')`.
4. `layouts/app.blade.php:13-43` renders `.site-header` with `.brand-mark` linking to `route('home')`, the `.burger-menu` button (`aria-expanded="false"`, `aria-controls="primary-nav"`), and four named route links that set `is-active` using `request()->routeIs(...)` (`layouts/app.blade.php:36-39`).
5. `layouts/app.blade.php:45-54` wraps `@yield('content')` inside `.site-body` (`flex: 1 0 auto` at `public/styles/style.css:196-200`) above `.footer` (`margin-top: auto` at `public/styles/style.css:814-818`), keeping the footer anchored to the bottom of short pages and rendering `date('Y')` (`layouts/app.blade.php:51`).
6. `layouts/app.blade.php:56-57` loads `asset('scripts/script.js')` at the end of `<body>`, followed by `@stack('scripts')` (used by `pages/home.blade.php:132-134` to load `public/scripts/fetch.js`).
7. `public/styles/style.css` adapts layout across three `max-width` breakpoints:
   - `900px` (`style.css:844-862`): `.banner` stacks to 1 column, `.catalog-grid` switches from 4 columns to 2, and `.article-controls-grid` drops its `320px` sidebar column below the article.
   - `768px` (`style.css:864-914`): `.burger-menu` becomes `inline-flex`, `.nav-links` hides until `.navbar.open` activates a full-width dropdown (`position: absolute; top: 100%`), and `.spec-list` collapses to 1 column.
   - `480px` (`style.css:916-932`): `.catalog-grid` switches to 1 column and `.banner-actions a` spans full width.
8. On `DOMContentLoaded` (`public/scripts/script.js:1-12`), `script.js` queries `.burger-menu` and `.navbar`. When clicked (`script.js:6-10`), it toggles `.open` on `.navbar`, writes `String(isOpen)` to `aria-expanded`, and switches `aria-label` between `'Закрити меню'` and `'Відкрити меню'`.

## Data touched

| Value | Where it is stored | Which flow writes it |
| --- | --- | --- |
| Active navigation link highlight (`.is-active`) | Server-rendered HTML class attribute (`layouts/app.blade.php:36-39`) | Blade view evaluation of `request()->routeIs(...)` |
| `.navbar` `open` class, `aria-expanded`, `aria-label` | In-memory DOM attributes on `.navbar` and `.burger-menu` | `DOMContentLoaded` click handler (`public/scripts/script.js:6-10`) |
| Static CSS, JS, and image assets | Browser HTTP cache | Static file responses from `public/` |

## Failure modes — [CONFIRMED from code, not observed]

| Failure | What the code does | What the user sees |
| --- | --- | --- |
| Unknown route requested (for example `/index.html` or `/about.html`) | `routes/web.php:7-12` defines no fallback or `.html` redirect routes | Standard Laravel 404 Not Found response |
| Missing `.burger-menu` or `.navbar` in a custom view | `if (burgerMenu && navbar)` (`public/scripts/script.js:5`) skips binding without throwing | No JavaScript error; menu toggle does not bind |
| `public/styles/style.css` fails to load | Browser renders unstyled semantic HTML (`<header>`, `<nav>`, `<main>`, `<footer>`) | Plain vertical document without grid or card layout |
| Web server document root points to repo root instead of `public/` | `asset('styles/style.css')` and `public/index.php` paths fail to match URL structure | Missing styles/scripts or directory listing unless served from `public/` (or via `artisan serve`) |

## What is NOT in this flow

- **Bootstrap CDN or `@vite` bundle**: `layouts/app.blade.php:7-9,56-57` loads only `public/styles/style.css` and `public/scripts/script.js`. `resources/css/app.css` and `resources/js/app.js` are not included.
- **Legacy SCSS compilation**: `public/styles/scss/` is left over from the static prototype and is not compiled into `public/styles/style.css`.
- **Automatic menu close on resize or Escape**: `public/scripts/script.js:1-12` only toggles `.open` on button click; pressing Escape or widening the viewport above `768px` leaves `.open` on `<nav>` (hidden visually by desktop CSS rules).

## Observations — [INFERRED, not verified at runtime]

- Switching from `window.onload` (in the static prototype) to `DOMContentLoaded` (`public/scripts/script.js:1`) and placing the `<script>` tag at the bottom of `<body>` (`layouts/app.blade.php:56`) ensures the mobile menu listener attaches as soon as HTML parsing completes, without waiting for catalog images to finish loading.

## Where the trace stops

The trace completes inside Laravel's web routing, Blade layout/views, `public/styles/style.css`, and `public/scripts/script.js`. Framework middleware internals inside `vendor/laravel/framework/` were not traced line-by-line.
