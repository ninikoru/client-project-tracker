# Client Project Tracker

A REST API and single-page UI for tracking client projects at a digital agency, built for the **Full Stack Developer Technical Assessment** (Laravel Full-Stack Developer).

**Stack:** Laravel 13 (PHP) · SQLite · Blade + Alpine.js + Tailwind CSS v4 (via Vite) — a single Laravel app serving both the JSON API and the frontend.

---

## Contents

- [Quick start](#quick-start)
- [Running the tests](#running-the-tests)
- [API reference](#api-reference)
- [Project structure](#project-structure)
- [Technical decisions & trade-offs](#technical-decisions--trade-offs)
- [Bonus features](#bonus-features)
- [What I'd do with more time](#what-id-do-with-more-time)
- [AI tool disclosure](#ai-tool-disclosure)

---

## Quick start

**Prerequisites:** PHP 8.3+, Composer, Node.js 18+/npm. No database server needed — this uses SQLite, a self-contained file-based database.

```bash
# 1. Install PHP dependencies
composer install

# 2. Copy the environment file and generate an app key
cp .env.example .env
php artisan key:generate

# 3. Create the SQLite database file
touch database/database.sqlite

# 4. Run migrations and seed the 12 sample projects from the assessment
php artisan migrate --seed

# 5. Install JS dependencies and build the frontend
npm install
npm run build

# 6. Serve the app
php artisan serve
```

Visit **http://localhost:8000** — you'll see the project list pre-populated with the 12 sample projects.

For active frontend development, `npm run dev` (in a second terminal, alongside `php artisan serve`) gives hot-reloading instead of `npm run build`. Alternatively, `composer dev` runs the server, queue listener, and Vite together in one command.

---

## Running the tests

```bash
composer test
# or
php artisan test
```

This runs the feature test suite (`tests/Feature/ProjectApiTest.php`) against an in-memory SQLite database (already configured in `phpunit.xml`), covering:

- Listing, showing, creating, updating, and deleting projects
- Validation errors (missing required fields, invalid status/priority, due date before start date)
- The 404 response for a missing project
- Search, status filter, priority filter, and sorting

---

## API reference

All endpoints are under `/api/projects` (see [why](#apiprojects-vs-projects) below). Responses are JSON.

| Method | Endpoint             | Description                                                                                 |
| ------ | -------------------- | ------------------------------------------------------------------------------------------- |
| GET    | `/api/projects`      | List projects (supports `search`, `status`, `priority`, `sort_by`, `sort_dir` query params) |
| GET    | `/api/projects/{id}` | Get a single project                                                                        |
| POST   | `/api/projects`      | Create a project                                                                            |
| PUT    | `/api/projects/{id}` | Update a project (full replacement)                                                         |
| DELETE | `/api/projects/{id}` | Delete a project                                                                            |

**Project shape** (request body for POST/PUT, and the `data` field of every response):

```json
{
    "client_name": "Acme Corporation",
    "project_name": "Corporate Website Redesign",
    "description": "Redesign and modernize the company's corporate website.",
    "status": "In Progress",
    "priority": "High",
    "start_date": "2026-06-01",
    "due_date": "2026-07-15"
}
```

- `status`: one of `Planning`, `In Progress`, `On Hold`, `Completed`
- `priority`: one of `Low`, `Medium`, `High`
- `due_date` cannot be earlier than `start_date` (same day is allowed)
- `client_name` and `project_name` are required

**List filters** — all optional, combine freely:

```
GET /api/projects?search=realty&status=On+Hold&priority=Medium&sort_by=due_date&sort_dir=asc
```

`sort_by` accepts `due_date`, `start_date`, `priority`, `status`, `client_name`, `project_name`, `created_at`. `sort_dir` accepts `asc` or `desc`.

**Error responses:**

Validation failure (`422`):

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "client_name": ["The client name field is required."],
        "due_date": ["Due date cannot be earlier than the start date."]
    }
}
```

Not found (`404`):

```json
{ "message": "Project not found." }
```

---

## Project structure

```
app/
  Enums/                    ProjectStatus, ProjectPriority (single source of truth for valid values)
  Models/Project.php        Eloquent model + search/status/priority/sorted query scopes
  Http/
    Controllers/
      Api/ProjectController.php   The 5 REST endpoints
      ProjectPageController.php   Serves the one Blade view
    Requests/                StoreProjectRequest / UpdateProjectRequest (shared base class)
    Resources/ProjectResource.php   Shapes the JSON output
routes/
  api.php                   REST API routes
  web.php                   Single page route
database/
  migrations/               projects table
  seeders/                  ProjectSeeder, reading database/seeders/data/projects.json
  factories/                ProjectFactory (used by tests)
resources/
  views/projects/index.blade.php   The whole UI (list, filters, create/edit drawer, delete confirm)
  css/app.css               Tailwind v4 theme tokens + component classes
  js/
    app.js                  Alpine bootstrap
    project-tracker.js       All frontend state/behavior (fetches, form handling, filters)
tests/Feature/ProjectApiTest.php
```

---

## Technical decisions & trade-offs

**One Laravel app, not a separate frontend project.** The brief allows any frontend framework, but for a Laravel-focused assessment I wanted to show comfort with Laravel's own full-stack tools rather than bolting on a React/Vue SPA. Blade renders one shell page; Alpine.js handles all the interactivity (fetching, filtering, the create/edit drawer, delete confirmation) by calling the same REST API a separate frontend would use. This keeps the API genuinely decoupled (it doesn't know or care that Blade+Alpine is consuming it) while avoiding a second toolchain, a second repo, and CORS configuration — one `composer install && npm install` gets you everything.

**`/api/projects` vs `/projects`.** The requirements list the endpoints as `GET /projects`, etc. I mounted them at `/api/projects` instead, which is Laravel's standard convention for API routes (`routes/api.php` is auto-prefixed with `/api`) and keeps the JSON API cleanly separated from `/`, which serves the Blade page. I considered matching the literal path from the brief, but that would mean either putting API routes in `routes/web.php` (mixing concerns) or fighting the framework's default routing setup for no real benefit — the exact path prefix isn't meaningful to the assessment's intent, and `/api/...` is what any Laravel developer would expect to find.

**snake_case field names, everywhere.** `client_name`, `start_date`, etc., matching Eloquent/Laravel convention, rather than the `clientName`/`startDate` camelCase used in the provided `test_data.json`. Rather than translating casing on every request/response (extra code, extra risk, for a purely cosmetic difference), I kept one convention throughout the app and did the one necessary translation in a single place: `ProjectSeeder` reads the original camelCase JSON as-is and maps it to snake_case columns when importing.

**PHP enums for status/priority.** `ProjectStatus` and `ProjectPriority` are backed enums, used as Eloquent casts and in validation (`Rule::enum(...)`). This means the list of valid values exists in exactly one place in the backend, instead of being duplicated across migrations, validation rules, and model logic.

**Full replacement on `PUT`, not partial update.** The brief specifies `PUT` (not `PATCH`), so `UpdateProjectRequest` validates all fields as required, same as create. The frontend form always sends the complete record, which also keeps its state management simpler.

**No authentication.** See [Bonus features](#bonus-features) below.

**File-based sessions/cache instead of the database driver.** The default Laravel skeleton points sessions/cache/queue at database tables meant for a `users` table this app doesn't have (no auth = no users). Rather than keep an unused `users` migration around just to satisfy that default, I removed it and switched sessions/cache to the file driver and the queue to `sync` — all zero-config, appropriate for an app this size, and one less moving part for you to set up.

---

## Bonus features

The brief said to only take on bonus points that were genuinely doable well, so here's what's in and what's out, and why:

**Included:**

- **Search** — matches against client name or project name (`?search=`)
- **Filtering by status** and **filtering by priority** (`?status=`, `?priority=`)
- **Sorting** — by due date, start date, priority, status, client name, or project name, either direction (`?sort_by=`, `?sort_dir=`)

These are implemented as Eloquent query scopes (`scopeSearch`, `scopeStatus`, `scopePriority`, `scopeSorted` on `Project`) composed in the controller's `index()` method, all exposed through the same `GET /api/projects` endpoint via query parameters, and surfaced in the UI as a filter bar above the table.

- **Unit/feature tests** — a lean PHPUnit feature-test suite for the API (CRUD, validation, and the filter/search/sort behavior above). This one was flagged as optional/uncertain in the brief; I chose to include it because Laravel's testing tools make it cheap to do well, and it directly demonstrates the validation and error-handling behavior the rubric asks about. It's intentionally scoped to the API layer rather than trying to cover everything.

**Left out, on purpose:**

- **Authentication.** Nothing in the requirements implies multiple users or access control, and there's no user model in the brief to build it around. Adding auth would mean inventing requirements (who are the users? do all project managers see all projects, or only their own?) rather than following the spec.
- **Docker setup** and **Deployment** — excluded.

---

## What I'd do with more time

- **Pagination** for the project list — fine at 12 sample rows, but a real agency tracker would eventually need it. The API is already shaped as `{"data": [...]}`, so swapping `get()` for `paginate()` in `ProjectController::index()` is a small change; the frontend would need matching page-through UI.
- **Optimistic UI updates** — right now every create/edit/delete refetches the full list; for a larger project count, updating local state directly (and only refetching on failure) would feel snappier.
- **Soft deletes** — an agency tracker plausibly wants an "undo" on accidental deletion rather than immediate hard deletes.
- **A proper end-to-end run** — see the note in [AI tool disclosure](#ai-tool-disclosure); I'd want to actually run `composer install`, `php artisan serve`, and click through the UI myself before calling this done.

---

## AI tool disclosure

This project was built with the help of **Claude** (Anthropic).

One specific limitation worth being upfront about: it was built inside a sandboxed environment without network access to Packagist (Composer's package registry), so `composer install` could not be run there, and the app/tests were never executed end-to-end before delivery. To compensate: every PHP file was checked with `php -l` for syntax errors, the exact Laravel 13 skeleton was pulled fresh from [github.com/laravel/laravel](https://github.com/laravel/laravel) to make sure boilerplate (routing config, config files, etc.) matches the real framework rather than being reconstructed from memory, and the application logic was reviewed carefully against Laravel's actual conventions. Still, please treat `composer install && composer test` as the real first checkpoint, not a formality.
