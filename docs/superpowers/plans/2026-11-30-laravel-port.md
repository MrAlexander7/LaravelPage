# Unix_system Laravel Port Implementation Plan

> **For agentic workers:** Follow `AGENTS.md` (Multi-Agent Branch Workflow) + `ponytail` + `humanizer` + `unslop`. Subagents never run `.git`-mutating commands; the Main Orchestrator commits and merges each branch after `qa-tester` and `code-reviewer` pass.

**Goal:** Port the `Unix_system` static site to Laravel 12/13 with SQLite, a complete Contact Feedback vertical slice, and an `unslop` + `humanizer` UI redesign.

**Spec:** `docs/superpowers/specs/2026-11-30-laravel-port-design.md`

## Branch 1 (`feat/laravel-foundation`): Laravel Scaffold, Shared Layout & Pages
- **Files**: `php-local.cmd`, `.env`, `.env.example`, `.gitignore`, `routes/web.php`, `app/Http/Controllers/PageController.php`, `resources/views/layouts/app.blade.php`, `resources/views/pages/{home,about,contact,login}.blade.php`, `public/{images,styles,scripts}`, `tests/Feature/PagesTest.php`.
- **Verification**: `.\php-local.cmd artisan test` passes all route, Blade asset, and login validation tests.

## Branch 2 (`feat/contact-feedback-pipeline`): Contact Route, FormRequest, Validator, Service, Migration, Table & Latest-10 View
- **Files**:
  - `database/migrations/2026_11_30_000001_create_contact_messages_table.php`
  - `app/Models/ContactMessage.php`
  - `app/Validators/ContactMessageValidator.php`
  - `app/Http/Requests/StoreContactMessageRequest.php`
  - `app/Services/ContactMessageService.php`
  - `app/Http/Controllers/ContactMessageController.php`
  - `routes/web.php`, `app/Http/Controllers/PageController.php` (remove temp `contact()`)
  - `resources/views/pages/contact.blade.php`
  - `database/seeders/DatabaseSeeder.php`
  - `tests/Unit/ContactMessageValidatorTest.php`, `tests/Feature/ContactMessageFlowTest.php`
- **Verification**: `.\php-local.cmd artisan migrate:fresh --seed --force` + `.\php-local.cmd artisan test` pass unit & feature tests (valid submit -> `#submitted-result` + in `#latest-messages-list`; invalid submit -> validation errors + 0 DB inserts; 12 records -> exactly 10 newest rendered).

## Branch 3 (`feat/unslop-ui-redesign`): 9-Pass `unslop` + `humanizer` Redesign & Browser QA
- **Files**: `resources/views/layouts/app.blade.php`, `resources/views/pages/*.blade.php`, `public/styles/style.css`, `public/scripts/script.js`, `public/scripts/fetch.js`.
- **Verification**: `.\php-local.cmd artisan test`, `code-reviewer` (`unslop` + `humanizer` + `ponytail-review`), and live `browser` subagent verification across `/`, `/about`, `/contact` (form submit + result + latest-10), and `/login`.

## Branch 4 (`feat/codebase-map-laravel`): Codebase Map Update
- **Files**: `docs/codebase-map/**`.
- **Verification**: `qa-tester` + `code-reviewer` check links, line citations, Mermaid diagrams, and `.\php-local.cmd artisan test`.
