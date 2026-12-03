# Dependency Graph

Module and asset dependencies across entry points, controllers, request validation, services, Eloquent models, Blade templates, SQLite migrations, and `public/` assets.

Diagram: [03-dependency-graph.mmd](./03-dependency-graph.mmd)

```mermaid
flowchart LR
    subgraph Entry["Entry and Routing"]
        PublicIdx["public/index.php"]
        BootApp["bootstrap/app.php"]
        BootProv["bootstrap/providers.php"]
        WebRoutes["routes/web.php"]
        ConsoleRoutes["routes/console.php"]
    end

    subgraph ControllersReq["app/Http/"]
        PageCtrl["Controllers/PageController.php"]
        ContactCtrl["Controllers/ContactMessageController.php"]
        BaseCtrl["Controllers/Controller.php"]
        StoreReq["Requests/StoreContactMessageRequest.php"]
    end

    subgraph Domain["app/Validators, Services, Models"]
        Validator["Validators/ContactMessageValidator.php"]
        Service["Services/ContactMessageService.php"]
        ContactModel["Models/ContactMessage.php"]
        UserModel["Models/User.php"]
        AppProv["Providers/AppServiceProvider.php"]
    end

    subgraph Views["resources/views/"]
        Layout["layouts/app.blade.php"]
        HomeView["pages/home.blade.php"]
        AboutView["pages/about.blade.php"]
        ContactView["pages/contact.blade.php"]
        LoginView["pages/login.blade.php"]
    end

    subgraph DatabaseDir["database/"]
        MsgMigration["migrations/2026_11_30_000001_create_contact_messages_table.php"]
        UsersMigration["migrations/0001_01_01_000000_create_users_table.php"]
        Seeder["seeders/DatabaseSeeder.php"]
        UserFactory["factories/UserFactory.php"]
        SQLiteDB[("database.sqlite")]
    end

    subgraph PublicAssets["public/ Active Assets"]
        StyleCSS["styles/style.css"]
        ScriptJS["scripts/script.js"]
        FetchJS["scripts/fetch.js"]
        Images["images/banner.png, OIP*.jpg, distro logos"]
    end

    subgraph UnusedAssets["Legacy and Unused Scaffold"]
        LegacySCSS["public/styles/scss/* + style.css.map"]
        ViteCfg["vite.config.js + package.json"]
        AppCSS["resources/css/app.css"]
        AppJS["resources/js/app.js"]
    end

    subgraph External["External"]
        Ipify(["api.ipify.org"])
        DistroSites(["8 Distro URLs"])
    end

    PublicIdx --> BootApp
    BootApp --> WebRoutes
    BootApp --> ConsoleRoutes
    BootProv --> AppProv

    WebRoutes --> PageCtrl
    WebRoutes --> ContactCtrl
    PageCtrl --> BaseCtrl
    ContactCtrl --> BaseCtrl

    ContactCtrl --> StoreReq
    ContactCtrl --> Service
    ContactCtrl --> Validator
    StoreReq --> Validator
    Service --> ContactModel
    ContactModel --> SQLiteDB

    PageCtrl --> HomeView
    PageCtrl --> AboutView
    PageCtrl --> LoginView
    ContactCtrl --> ContactView

    HomeView --> Layout
    AboutView --> Layout
    ContactView --> Layout
    LoginView --> Layout

    Layout --> StyleCSS
    Layout --> ScriptJS
    Layout --> Images
    HomeView --> FetchJS
    HomeView --> Images
    HomeView -.-> DistroSites
    FetchJS --> Ipify

    Seeder --> ContactModel
    Seeder --> UserModel
    Seeder --> UserFactory
    MsgMigration --> SQLiteDB
    UsersMigration --> SQLiteDB

    ViteCfg --> AppCSS
    ViteCfg --> AppJS

    classDef unwired stroke-dasharray: 5 5,stroke:#999,color:#999;
    class LegacySCSS,ViteCfg,AppCSS,AppJS,UserModel,UserFactory unwired;
```

## Route-to-controller-to-view matrix

| Route | Controller method | Request / Validator / Service | Blade view | Page-specific assets / scripts |
| --- | --- | --- | --- | --- |
| `GET /` (`home`) | `PageController::home` (`PageController.php:11-32`) | None (`$request->ip()` fallback) | `pages/home.blade.php` | `public/scripts/fetch.js`, `banner.png`, 8 distro logos |
| `GET /about` (`about`) | `PageController::about` (`PageController.php:34-37`) | None | `pages/about.blade.php` | Shared layout assets only |
| `GET /contact` (`contact.index`) | `ContactMessageController::index` (`ContactMessageController.php:18-32`) | `ContactMessageService`, `ContactMessageValidator::ALLOWED_DISTROS` | `pages/contact.blade.php` | Shared layout assets only |
| `POST /contact` (`contact.store`) | `ContactMessageController::store` (`ContactMessageController.php:34-42`) | `StoreContactMessageRequest` -> `ContactMessageValidator`, `ContactMessageService` | Redirects to `contact.index` | Session flash (`submitted_message_id`, `status`) |
| `GET /login` (`login`) | `PageController::login` (`PageController.php:39-42`) | None | `pages/login.blade.php` | Shared layout assets only |
| `POST /login` (`login.attempt`) | `PageController::loginAttempt` (`PageController.php:44-63`) | Inline `$request->validate(...)` | Redirects to `login` | Session flash (`login_status`) |

All four rendered Blade pages extend `resources/views/layouts/app.blade.php:1-59`, which loads `public/images/OIP (4).jpg`, `public/styles/style.css`, and `public/scripts/script.js` via `asset()`.

## Validation and service layering

**CONFIRMED**: Contact feedback separates HTTP input handling, reusable validation rules, and database access:

1. `StoreContactMessageRequest` (`app/Http/Requests/StoreContactMessageRequest.php:16-59`) trims string fields in `prepareForValidation()` and delegates `rules()`, `messages()`, `attributes()`, and `withValidator()` to `ContactMessageValidator`.
2. `ContactMessageValidator` (`app/Validators/ContactMessageValidator.php:11-120`) defines `ALLOWED_DISTROS` (10 options), Laravel validation rules, Ukrainian messages, attribute names, and `attachAfterHooks()` (requiring at least 3 distinct Unicode letters via `/\p{L}/u` when `message` has no earlier error). Its `make()` and `validate()` methods let `tests/Unit/ContactMessageValidatorTest.php:24-75` run the validator without HTTP.
3. `ContactMessageService` (`app/Services/ContactMessageService.php:13-42`) wraps `ContactMessage::query()->create(...)`, `latest('id')->limit($limit)->get()`, and `find($id)` so `ContactMessageController` does not call Eloquent directly.

## CSS and asset divergence

**CONFIRMED**:

- **Legacy SCSS is no longer compiled into `public/styles/style.css`**: `public/styles/scss/main.scss` and its eight partials (moved from `styles/scss/` during the Laravel port) plus `public/styles/style.css.map` still sit on disk, while `public/styles/style.css:1-932` was rewritten directly for the UI redesign and has no `/*# sourceMappingURL=... */` comment. Editing files under `public/styles/scss/` has no effect on the site, and compiling them would overwrite the redesigned `public/styles/style.css`.
- **Vite and Tailwind scaffold is unused at runtime**: `vite.config.js:1-24`, `package.json:5-15`, `resources/css/app.css:1-9`, and `resources/js/app.js:1` exist from the Laravel starter template, yet `layouts/app.blade.php` has no `@vite` directive.
- **Clean class alignment**: Unlike the static site, `pages/home.blade.php:42` uses `<ul class="catalog-grid">`, matching `.catalog-grid` in `public/styles/style.css:378-385`, `854-856`, and `917-919`. Rules for `.Main`, `.control-panel`, `.ip-section`, `.surface-card`, `.submitted-result`, and `.latest-messages-list` are all defined in `public/styles/style.css:474-787`.
- **Duplicated distro metadata**: `PageController::home` (`app/Http/Controllers/PageController.php:13-26`) holds the distro names, URLs, and image paths, while `resources/views/pages/home.blade.php:5-16` duplicates distro names into `$distroMeta` for `family` and `year`, and `ContactMessageValidator::ALLOWED_DISTROS` (`app/Validators/ContactMessageValidator.php:11-22`) keeps a third list (the 8 distros plus `FreeBSD` and `Інший`).

## Database and testing dependencies

**CONFIRMED**:

- `database/migrations/2026_11_30_000001_create_contact_messages_table.php:14-24` creates `contact_messages` with an index on `created_at`.
- `database/seeders/DatabaseSeeder.php:17-62` depends on `User` (`UserFactory`) and `ContactMessage`, inserting 4 sample Ukrainian rows only when `ContactMessage::query()->count() === 0`.
- `phpunit.xml:20-35` runs `tests/Unit` and `tests/Feature` using SQLite `:memory:` and `array` drivers for cache and session, independent of `database/database.sqlite`.
- `php-local.cmd:1-4` injects `PHP_INI_SCAN_DIR=%~dp0.php` so `.php/sqlite.ini:1-2` enables `pdo_sqlite` and `sqlite3` on Windows.
