# Recommended Reading Order

Follow this sequence to understand the Laravel application from entry point to persistence and browser scripts without browsing files at random.

1. **Read `composer.json` (`1-86`), `.env.example` (`1-65`), and `php-local.cmd` (`1-4`) with `.php/sqlite.ini` (`1-2`)**
   - Why: Establishes the PHP/Laravel version requirements, Ukrainian locale, SQLite + file session configuration, and the Windows `PHP_INI_SCAN_DIR` wrapper.
   - Concept taught: Runtime configuration, local SQLite extension loading, and why `phpunit.xml` (`1-36`) isolates tests with `:memory:` SQLite.

2. **Read `public/index.php` (`1-20`), `bootstrap/app.php` (`1-21`), and `routes/web.php` (`1-12`)**
   - Why: Traces how HTTP requests boot Laravel and reach every controller action.
   - Concept taught: Full route table (`/`, `/about`, `/contact`, `/login`) and health endpoint (`/up`).

3. **Read `app/Http/Controllers/PageController.php` (`1-64`)**
   - Why: Covers three of the four pages (`home`, `about`, `login`) and the demo login `POST` handler.
   - Concept taught: Server-side `$clientIp` fallback, static `$systems` catalog array, and inline validation with flashed `login_status`.

4. **Read `app/Validators/ContactMessageValidator.php` (`1-120`) and `app/Http/Requests/StoreContactMessageRequest.php` (`1-60`)**
   - Why: Explains the input trimming, distro allowlist (`ALLOWED_DISTROS`), Ukrainian messages, and distinct-letter anti-spam hook before reading the controller that uses them.
   - Concept taught: Decoupling reusable Laravel validation rules (`make()` / `validate()`) from HTTP `FormRequest` binding.

5. **Read `app/Models/ContactMessage.php` (`1-28`), `app/Services/ContactMessageService.php` (`1-43`), and `app/Http/Controllers/ContactMessageController.php` (`1-43`)**
   - Why: Follows the core write/read pipeline for contact feedback end to end.
   - Concept taught: Controller-service-model separation, Post-Redirect-Get with flashed `submitted_message_id`, and `latest('id')->limit(10)` querying.

6. **Read `database/migrations/2026_11_30_000001_create_contact_messages_table.php` (`1-34`) and `database/seeders/DatabaseSeeder.php` (`1-63`)**
   - Why: Verifies exact SQLite column constraints and initial sample data.
   - Concept taught: Schema limits (`100`, `150`, `60`, `45`), `created_at` index, and idempotent seeding.

7. **Read `resources/views/layouts/app.blade.php` (`1-59`) and the four templates in `resources/views/pages/` (`home.blade.php`, `about.blade.php`, `contact.blade.php`, `login.blade.php`)**
   - Why: Shows how shared header/footer chrome, `@csrf`, `old()`, `@error`, and `@stack('scripts')` assemble the rendered HTML.
   - Concept taught: Server-side Blade inheritance without Vite or external CSS frameworks.

8. **Read `public/scripts/script.js` (`1-69`) and `public/scripts/fetch.js` (`1-24`)**
   - Why: Covers all client-side interactivity on top of the server-rendered HTML.
   - Concept taught: `DOMContentLoaded` menu toggling with ARIA state, guarded `.Main` style controls, single `#user-custom-style` updates, and progressive Ipify replacement over `$clientIp`.

9. **Skim `public/styles/style.css` (`1-932`, especially `:root` at `1-28` and media queries at `844-932`)**
   - Why: Confirms the active design system and responsive breakpoints (`900px`, `768px`, `480px`), contrasting it with the unused legacy `public/styles/scss/` folder.
   - Concept taught: Direct custom CSS tokens versus unused starter Vite/Tailwind and legacy SCSS files.

10. **Read `tests/Unit/ContactMessageValidatorTest.php` (`1-76`), `tests/Feature/PagesTest.php` (`1-79`), and `tests/Feature/ContactMessageFlowTest.php` (`1-106`)**
    - Why: Reviews the automated behavioral contract across validation edge cases, routing, login demo flash, and the 10-message contact list cap.
    - Concept taught: How tests exercise both standalone validator logic and full HTTP + SQLite round-trips.
