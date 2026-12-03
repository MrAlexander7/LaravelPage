# System Architecture

**Unix_system** runs as a server-rendered Laravel 13 application backed by SQLite, with vanilla JavaScript enhancing the navigation menu, article style controls, and IP display in the browser.

Diagram: [02-system-architecture.mmd](./02-system-architecture.mmd)

```mermaid
flowchart TB
    User["Visitor Browser"]

    subgraph Assets["Static Web Assets (public/)"]
        CSS["Custom Stylesheet (public/styles/style.css)"]
        JS["Client Scripts (public/scripts/script.js, fetch.js)"]
        Images["Image Assets (public/images/*.png, *.jpg)"]
        LegacySCSS["Legacy SCSS + Map (public/styles/scss/, style.css.map)"]
    end

    subgraph LaravelApp["Laravel 13 Application (PHP 8.3+ / public/index.php)"]
        Router["Web Router (routes/web.php)"]
        PageCtrl["PageController (home, about, login, loginAttempt)"]
        ContactCtrl["ContactMessageController (index, store)"]
        FormReq["StoreContactMessageRequest"]
        Validator["ContactMessageValidator"]
        Service["ContactMessageService"]
        ContactModel["ContactMessage Model"]
        UserModel["User Model (app/Models/User.php)"]
        Blade["Blade Templates (layouts/app + pages/*)"]
        ViteScaffold["Vite + Tailwind Scaffold (resources/css, js, vite.config.js)"]
    end

    subgraph Storage["Local Persistence"]
        SQLite[("SQLite (database.sqlite / contact_messages)")]
        Sessions[("Session Files (storage/framework/sessions)")]
    end

    subgraph External["External Services"]
        Ipify(["Ipify JSON API (api.ipify.org)"])
        DistroSites(["External Distro Sites (8 Linux links)"])
    end

    User -->|"GET / POST HTTP"| Router
    Router -->|"GET /, /about, /login + POST /login"| PageCtrl
    Router -->|"GET /contact, POST /contact"| ContactCtrl
    ContactCtrl -->|"validates via"| FormReq
    FormReq -->|"delegates rules and hooks"| Validator
    ContactCtrl -->|"storeMessage / getLatestMessages / findSubmittedMessage"| Service
    Service -->|"Eloquent queries"| ContactModel
    ContactModel -->|"SQLite PDO"| SQLite
    PageCtrl -->|"renders"| Blade
    ContactCtrl -->|"renders"| Blade
    PageCtrl -->|"flash login_status / errors"| Sessions
    ContactCtrl -->|"flash status / submitted_message_id"| Sessions
    Blade -->|"HTML response + asset links"| User
    User -->|"GET static files"| CSS
    User -->|"GET static files"| JS
    User -->|"GET static files"| Images
    JS -->|"fetch GET ?format=json"| Ipify
    Blade -.->|"outbound target=_blank links"| DistroSites

    classDef unwired stroke-dasharray: 5 5,stroke:#999,color:#999;
    class LegacySCSS,UserModel,ViteScaffold unwired;
```

## Runtime boundaries

### Laravel HTTP boundary

**CONFIRMED**: Every dynamic route enters through `public/index.php:18-20`, boots `bootstrap/app.php:8-21`, and dispatches through `routes/web.php:7-12`:

- `PageController` (`app/Http/Controllers/PageController.php:9-64`) handles `GET /` (`home`), `GET /about` (`about`), `GET /login` (`login`), and `POST /login` (`loginAttempt`). It passes the 8-item `$systems` array and `$request->ip() ?? '127.0.0.1'` to `pages.home`.
- `ContactMessageController` (`app/Http/Controllers/ContactMessageController.php:12-43`) handles `GET /contact` (`index`) and `POST /contact` (`store`). Incoming `POST` payloads pass through `StoreContactMessageRequest` (`app/Http/Requests/StoreContactMessageRequest.php:9-60`), which trims inputs and delegates rules and `after` hooks to `ContactMessageValidator` (`app/Validators/ContactMessageValidator.php:9-120`).
- `ContactMessageService` (`app/Services/ContactMessageService.php:8-43`) isolates Eloquent reads and writes for `ContactMessage` (`app/Models/ContactMessage.php:7-28`), fetching the flashed submission by ID and listing the 10 newest records (`latest('id')->limit(10)`).
- Blade views (`resources/views/layouts/app.blade.php:1-59` and `resources/views/pages/*.blade.php`) render the final HTML on the server, including CSRF tokens (`@csrf`), validation errors (`@error`), old input (`old()`), and flashed banners (`status`, `login_status`).

### Local persistence

**CONFIRMED**:

- **SQLite**: `.env.example:23` configures `DB_CONNECTION=sqlite`, pointing to `database/database.sqlite` (`config/database.php:35-45`). `contact_messages` (`database/migrations/2026_11_30_000001_create_contact_messages_table.php:14-24`) stores `name` (100), `email` (150), `favorite_distro` (60), `message` (text), `ip_address` (nullable 45), and timestamps. On Windows, `php-local.cmd:1-4` points `PHP_INI_SCAN_DIR` to `.php/sqlite.ini:1-2` so `pdo_sqlite` and `sqlite3` are active.
- **Sessions**: `.env.example:30` sets `SESSION_DRIVER=file` (default fallback in `config/session.php:21` is `database`), storing CSRF tokens, validation error bags, old input, `status`, `login_status`, and `submitted_message_id` across PRG redirects.

### Client browser boundary

**CONFIRMED**: Browsers load static files directly from `public/`:

- `public/styles/style.css:1-932` styles all four pages (including login and contact forms) using CSS custom properties (`:root`) and media queries at `900px`, `768px`, and `480px`. Bootstrap CDN from the static prototype has been removed.
- `public/scripts/script.js:1-69` binds the `.burger-menu` click listener on `DOMContentLoaded` (updating `aria-expanded` and `aria-label`) and defines five global functions called from inline attributes on `pages/home.blade.php:97-117` (`changeTextColor`, `toggleBackgroundColor`, `changeFontSize`, `changeWidth`, `applyCustomCSS`).
- `public/scripts/fetch.js:1-24` is pushed only by `pages/home.blade.php:132-134` and runs on `DOMContentLoaded`, requesting `https://api.ipify.org/?format=json` and replacing the server-rendered `$clientIp` text in `#ip-display` if a valid IP returns.

### External services

- **Ipify (`https://api.ipify.org/?format=json`)**: Public JSON IP lookup called from `public/scripts/fetch.js:7`. On failure or non-2xx HTTP status, `fetch.js:20-23` leaves the server-rendered `$clientIp` visible.
- **Linux distribution sites**: Eight outbound `target="_blank"` links rendered from `PageController::home` (`app/Http/Controllers/PageController.php:14-24`).

### Unwired or scaffolded parts

**CONFIRMED**:

- `public/styles/scss/` (`main.scss` and 8 partials) and `public/styles/style.css.map` remain from the static version; `public/styles/style.css` has no `sourceMappingURL` and was rewritten directly.
- `vite.config.js:1-24`, `resources/css/app.css:1-9`, `resources/js/app.js:1`, and Tailwind CSS devDependencies in `package.json:9-15` are Laravel scaffold files not loaded by `layouts/app.blade.php`.
- `App\Models\User` (`app/Models/User.php:15-32`) is seeded by `DatabaseSeeder` (`database/seeders/DatabaseSeeder.php:19-24`) but is not queried by `PageController::loginAttempt`.
- No cache backend, queue worker, or mailer integration is used by application controllers (`CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log` in `.env.example:38-50`).
