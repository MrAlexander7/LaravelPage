# Open Questions

## Confirmed unknowns

These points cannot be determined from the repository alone:

1. **Production web server and PHP configuration**: `php-local.cmd:1-4` and `.php/sqlite.ini:1-2` address local Windows CLI execution (`PHP_INI_SCAN_DIR`). How PHP, SQLite extensions, and the `public/` document root are configured in a target deployment environment is not specified.
2. **Whether `App\Models\User` and login will remain demo-only**: `PageController::loginAttempt` (`app/Http/Controllers/PageController.php:44-63`) validates credentials format without querying `users` (`app/Models/User.php`), while `DatabaseSeeder` (`database/seeders/DatabaseSeeder.php:19-24`) seeds `test@example.com`. Whether full session authentication, registration, or password reset is planned is unstated in code.
3. **Retention and moderation policy for `contact_messages`**: `ContactMessageService::getLatestMessages(10)` shows the 10 newest submissions publicly on `/contact`, including rows older than 10 remaining in SQLite indefinitely. No admin view, deletion route, or rate limiting exists.
4. **Role of `SESSION_DRIVER=file` vs `config/session.php`**: `.env.example:30` sets `SESSION_DRIVER=file` while `config/session.php:21` defaults to `'database'` (matching the `sessions` table in `0001_01_01_000000_create_users_table.php:30-37`). Which driver is preferred outside `.env.example` is undocumented.
5. **Status of `docs/superpowers/` planning files**: `docs/superpowers/specs/2026-11-30-laravel-port-design.md` and `docs/superpowers/plans/2026-11-30-laravel-port.md` sit in the repository alongside the completed implementation and were not compared line-by-line against final code.

## Questions for the developer

1. **Cleanup of unused assets**: Should `public/styles/scss/`, `public/styles/style.css.map`, and the unused Vite/Tailwind files (`vite.config.js`, `resources/css/app.css`, `resources/js/app.js`, `package.json`) be removed, or will `public/styles/style.css` eventually be migrated into Vite?
2. **Distro catalog source of truth**: Should the 8-item `$systems` array in `PageController::home`, `$distroMeta` in `pages/home.blade.php`, and `ContactMessageValidator::ALLOWED_DISTROS` be unified into one config array or database table?
3. **Stock `OIP*.jpg` filenames and `mailto:` address**: Should `public/images/OIP*.jpg` be renamed to distro names, and should `mailto:admin@unix-system.local` (`resources/views/pages/contact.blade.php:12`) be replaced with a real contact address?
4. **Contact form spam and rate protection**: Beyond the 3-distinct-letter check in `ContactMessageValidator`, should `POST /contact` add Laravel rate limiting (`throttle` middleware) or hide public display of submitted messages?
5. **Style control panel persistence**: Should `.control-panel` remain transient DOM state on `/` or persist in `localStorage` / session?

## What was not explored

All custom application code, routes, migrations, seeders, Blade views, `public/` scripts/styles, and PHPUnit tests were read in full. The following areas were not inspected line-by-line:

- **`vendor/` and `composer.lock`**: Third-party Composer packages (`laravel/framework ^13.17`, `phpunit/phpunit ^12.5.12`, etc.) were verified via `composer.json:1-86` rather than reading framework internals.
- **`config/` files beyond `database.php` and `session.php` headers**: `config/{app,auth,cache,filesystems,logging,mail,queue,services}.php` were not read in full; values reported here come from `.env.example:1-65` and `phpunit.xml:20-35`.
- **Default Laravel migrations `0001_01_01_000001_create_cache_table.php` and `0001_01_01_000002_create_jobs_table.php`**: Verified to exist via `git ls-files`, not read because neither cache nor queues are used by application controllers.
- **`storage/`, `.git/`, `.idea/`, `.agents/`, and `docs/superpowers/`**: Framework runtime directories, local IDE metadata (`HTMLPage.iml`), agent skill rules, and design/plan notes were excluded from application mapping.
- **`public/images/` binary payloads**: Image presence was verified, not pixel contents.
- **Live runtime execution**: This map update relied on reading source files and static inspection; `php-local.cmd artisan test` and browser verification were not executed in this documentation task.
