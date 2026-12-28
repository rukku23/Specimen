# Specimen — Kanban Bug Tracker

A Trello- and Jira-style Kanban bug tracker built with **Laravel 9** (Sanctum bearer-token API + SQLite) and **Vue 3** (Pinia, Vue Router, Vite, Apache ECharts).

---

## 1. Setup

### Prerequisites

- **PHP** `^8.0.2` with `pdo_sqlite`, `openssl`, `mbstring`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json` (verified on PHP `8.0.30`)
- **Composer** 2.x
- **Node.js** 18+ / 20+ and **npm**
- **Git**

### Fresh-Clone Installation

Run the following commands in PowerShell:

```powershell
# 1. Clone and enter the project
git clone https://github.com/rukku23/specimen.git
cd specimen

# 2. Install PHP and JS dependencies
composer install
npm ci

# 3. Configure environment and app key
Copy-Item .env.example .env
php artisan key:generate

# 4. Create the SQLite database and run migrations
New-Item -ItemType File -Path database\database.sqlite
php artisan migrate

# 5. Build the frontend
npm run build
```

If PHP is not on your PATH and you use XAMPP, replace `php` in the Artisan commands with `& "C:\xampp\php\php.exe"`.

On macOS/Linux, use `cp .env.example .env` and `touch database/database.sqlite` for the environment and database files.

### Running the App

**Option 1: Run the built app**

After completing the installation steps:

```powershell
php artisan serve
```

Open the local URL shown in the terminal. Register an account to start using the app.

**Option 2: Run in development mode**

Open two terminals in the project folder.

Terminal 1:

```powershell
php artisan serve
```

Terminal 2:

```powershell
npm run dev
```

### Tests

Build the frontend assets first on a fresh clone (so `public/build/manifest.json` exists for `ExampleTest`), then run the suite:

```powershell
npm run build
php artisan test
```

Tests run against an isolated in-memory SQLite database (`phpunit.xml`).

### Email Reminders & Queue Worker (Optional)

Configure SMTP credentials in `.env` (placeholders are in `.env.example`, with `QUEUE_CONNECTION=database`), then run the worker and scheduler in separate terminals:

```powershell
php artisan queue:work --tries=3
```

```powershell
php artisan schedule:work
```

To trigger reminders immediately:

```powershell
php artisan specimen:send-reminders
```

---

## 2. Features

### Core Features (Brief Requirements)

- **Authentication:** Register, log in (case-insensitive email, rate-limited at 10/min), and log out (revokes current Sanctum bearer token).
- **Boards:** Create, list, view, rename, and delete user-owned boards.
- **Columns:** Add, rename, reorder (0-based), and delete columns with cascade card deletion.
- **Cards:** Create (title + optional description), edit, delete, move between columns, and reorder within columns with persistent 0-based positions.
- **Isolation:** Cross-user and missing resources both return `404` JSON; unauthenticated requests return `401`.
- **Vue UI:** Side-by-side columns and cards, drag-and-drop plus a keyboard-accessible Move dialog, inline validation, and error banners/toasts.

### Optional Extras Implemented

- **Issue Keys, Types, Priorities & Detail Drawer:** Auto-generated per-board keys (`SP-1`, etc.), types (`Bug`, `Task`, `Feature`, `Story`, `Epic`, `Subtask`), priorities, due/start dates, parent links, and an editable side drawer (`WorkItemDetailDrawer.vue`).
- **Status-Based Board View & Tab Icons:** Status view (`To Do`, `In Progress`, `In Review`, `Done`) backed by `columns.status_key` with an **Unassigned** section for cards in custom columns, plus a toggle to the **Columns** view.
- **Activity History, Summary, Work Table, Timeline, Reports & Forms:** Transactional `activity_logs`, `is_done`/`resolved_at` completion tracking, ECharts reports with CSV export (formula-injection escaped), intake forms, and saved filters.
- **Local AI Helpers & Reminders:** Owner-scoped TF-IDF + cosine similarity duplicate detection (`POST /api/ai/duplicates`), rule-based triage (`POST /api/ai/triage`), board-aware `Ask AI` (`POST /api/ai/ask`), and queued due-soon/overdue email reminders (`specimen:send-reminders`).

---

## 3. API Reference

All routes are prefixed with `/api` and return JSON (`JsonResource::withoutWrapping()`). Every route except `/api/register` and `/api/login` requires `Authorization: Bearer <token>`.

| Method | Route | Request Body | Success | Errors |
|---|---|---|---|---|
| `POST` | `/api/register` | `name`, `email`, `password` (min 8) | `201` `{ token, user }` | `422` |
| `POST` | `/api/login` | `email`, `password` | `200` `{ token, user }` | `401`, `422` |
| `POST` | `/api/logout` | — | `204` | `401` |
| `GET` | `/api/boards` | — | `200` `[ board, ... ]` | `401` |
| `POST` | `/api/boards` | `name`, `with_default_columns?` (bool, default `true`) | `201` `board` | `401`, `422` |
| `GET` | `/api/boards/{id}` | — | `200` `board` + ordered `columns` & `cards` | `401`, `404` |
| `PATCH` | `/api/boards/{id}` | `name` | `200` `board` | `401`, `404`, `422` |
| `DELETE` | `/api/boards/{id}` | — | `204` | `401`, `404` |
| `POST` | `/api/boards/{id}/columns` | `name`, `is_done?` | `201` `column` | `401`, `404`, `422` |
| `PATCH` | `/api/columns/{id}` | `name?`, `position?` (0-based), `is_done?` | `200` `column` | `401`, `404`, `422` |
| `DELETE` | `/api/columns/{id}` | — | `204` | `401`, `404` |
| `POST` | `/api/columns/{id}/cards` | `title`, `description?`, optional metadata | `201` `card` | `401`, `404`, `422` |
| `PATCH` | `/api/cards/{id}` | `title?`, `description?`, optional metadata | `200` `card` | `401`, `404`, `422` |
| `DELETE` | `/api/cards/{id}` | — | `204` | `401`, `404` |
| `POST` | `/api/cards/{id}/move` | `column_id`, `position` (0-based) | `200` `card` | `401`, `404`, `422` |

**Note on brief differences:** `POST /api/boards` creates `To Do`, `In Progress`, `In Review`, and `Done` by default unless `with_default_columns: false` is passed. Extra endpoints (`POST /api/cards/{id}/status`, `/api/overview`, `/api/search`, `/api/notifications`, `/api/boards/{id}/reports`, `/api/ai/*`, `/api/saved-filters`) are additive and do not alter the required contract.

---

## 4. Design Decisions

- **Data model & ordering:** Ownership lives on `boards.user_id`; columns and cards inherit ownership via foreign keys with `cascadeOnDelete`. Positions are dense 0-based integers (`0..n-1`) without a unique index on `(column_id, position)` so renumbering inside `DB::transaction(..., 3)` with `lockForUpdate()` never collides mid-update (`App\Services\ColumnOrdering`, `App\Services\CardOrdering`).
- **Deleting a nonempty column:** Deleting a column cascades to delete its cards and renumbers the remaining columns in the same transaction. The UI prompts for confirmation showing how many cards will be removed.
- **Validation:** Form Requests trim `name` and `title` and lowercase `email` in `prepareForValidation()`. Blank/whitespace strings, oversized fields, out-of-range positions, and cross-board card moves return `422`.
- **Ownership & 404 uniformity:** Policies (`BoardPolicy`, `ColumnPolicy`, `CardPolicy`) return `Response::denyAsNotFound()` via `can` middleware before Form Request validation runs. `App\Exceptions\Handler` normalizes all `api/*` `404` responses to `{"message":"Not found."}`.
- **Backend & frontend structure:** Thin API controllers (`app/Http/Controllers/Api`), Form Requests, Eloquent Resources, Policies, and ordering services. The Vue 3 frontend uses Pinia (`auth`, `board`, `boards`, `toast`), Vue Router 4, and `resources/js/api/client.js`.
- **Status lanes & custom columns:** `columns.status_key` (`todo`, `in_progress`, `in_review`, `done`, unique per board) decouples status from column names. The Board page defaults to the 4-lane **Status** view (cards in custom columns appear in a collapsible **Unassigned** section) and provides a **Columns** toggle for full custom-column CRUD. `POST /api/cards/{id}/status` finds or creates the target status column and delegates to `CardOrdering::move()` so `completed_at`, `resolved_at`, and `activity_logs` stay consistent.

---

## 5. AI Use & Real Correction

AI assistance was used to scaffold and iterate on the Laravel API, Vue components, ECharts reports, and test suites. Every generated file was reviewed against the API contract and verified with PHPUnit and Vite builds.

**Real bug caught and fixed in `WorkItemDetailDrawer.vue`:**

When changing a card's status in the details drawer and clicking **Save changes**, `saveChanges()` initially called `await store.updateCard(...)` before `await store.setCardStatus(...)`. Because `updateCard()` silently reloaded the board and updated `props.card`, the `watch(() => props.card, ...)` handler fired immediately and ran `syncFromCard(c)`, resetting `selectedStatusKey.value` back to the card's old column status before `setCardStatus()` could run.

Fixed by capturing `targetStatusKey` and `statusChanged` before `updateCard()`, guarding the watcher with `if (!saving.value || c?.id !== oldC?.id)`, and calling `syncFromCard(props.card)` after both requests finish.

---

## 6. Next Steps

- Run an interactive browser E2E suite (Playwright/Cypress) covering registration, drag-and-drop, status changes, and mobile viewports.
- Replace free-text `assignee_name` with a per-board member directory so deadline reminders never miss a recipient due to a typo.
- Add optimistic concurrency checks (`updated_at`) for simultaneous edits across tabs.
