# Specimen — Kanban Bug Tracker

A Trello- and Jira-style Kanban bug tracker built with **Laravel 9** (Sanctum bearer-token API + SQLite) and **Vue 3** (Pinia, Vue Router, Vite, Apache ECharts).

---

## 1. Setup

### Prerequisites
- **PHP** `^8.0.2` with `pdo_sqlite`, `openssl`, `mbstring`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json` (verified on PHP `8.0.30`)
- **Composer** 2.x
- **Node.js** 18+ / 20+ and **npm**

### Fresh-Clone Installation

```powershell
# 1. Clone and enter the project
git clone --branch specimen-enhancements --single-branch https://github.com/rukku23/Specimen.git
cd Specimen

# 2. Install PHP and JS dependencies
composer install
npm ci

# 3. Configure environment and app key
Copy-Item .env.example .env
php artisan key:generate

# 4. Create SQLite database and run migrations
New-Item -ItemType File -Path database\database.sqlite -Force
php artisan migrate

# 5. Build frontend assets (required before running ExampleTest or serving production assets)
npm run build
```

*(On macOS/Linux, use `cp .env.example .env` and `touch database/database.sqlite`.)*

### Running the App

```powershell
# Development (two terminals)
# Terminal 1 — Laravel backend
php artisan serve

# Terminal 2 — Vue frontend
npm run dev

# Production
npm run build
php artisan serve
```

### Tests

```powershell
php artisan test
```

Tests run against an isolated in-memory SQLite database (`phpunit.xml`).

### Email Reminders & Queue Worker (Optional)

`.env.example` defaults to `QUEUE_CONNECTION=sync`, so `queue:work` is only needed if you set `QUEUE_CONNECTION=database` in `.env`:

```powershell
php artisan queue:work --tries=3
php artisan schedule:work
# Or trigger reminders immediately:
php artisan specimen:send-reminders
```

---

## 2. Features

### Core Features
- **Authentication:** Register, log in (case-insensitive email, rate-limited at 10/min), and log out (revokes current Sanctum bearer token).
- **Boards:** Create, list, view, rename, and delete user-owned boards.
- **Columns:** Add, rename, reorder (0-based), toggle `is_done`, and delete columns.
- **Cards:** Create (title + optional description), edit, delete, move between columns, and reorder within columns with persistent 0-based positions.
- **Isolation:** Cross-user and missing resources both return `404` JSON; unauthenticated requests return `401`.
- **Vue UI:** Side-by-side columns and cards, drag-and-drop plus a keyboard-accessible Move dialog, inline validation, and error banners/toasts.
- Column add, rename, reorder and delete are in the **Columns** view (toggle at the top right of the board).

The optional extras I'd most like reviewed are drag and drop and automated tests. The other additions are experimental.

### Optional Extras
- **Status-Based Board View:** 4-lane Status view (`To Do`, `In Progress`, `In Review`, `Done` backed by `columns.status_key`) with a collapsible **Unassigned** section for cards in custom columns, plus a **Columns** toggle.
- **Issue Keys, Types, Priorities & Detail Drawer:** Auto-generated per-board keys (`SP-1`, etc.), types, priorities, dates, parent links (with cycle detection), and `WorkItemDetailDrawer.vue`.
- **Activity History, Reports & Forms:** Transactional `activity_logs`, `is_done`/`resolved_at` completion tracking, ECharts reports (separate Lead time and Cycle time), CSV export, intake forms, and saved filters.
- **Local AI Helpers & Reminders:** Owner-scoped TF-IDF duplicate detection (`/api/ai/duplicates`), rule-based triage (`/api/ai/triage`), OpenAI `Ask AI` (`/api/ai/ask`), and queued due-soon/overdue email reminders (`specimen:send-reminders`).

---

## 3. API Reference

All routes are under `/api` and return JSON (`JsonResource::withoutWrapping()`). Every route except `/api/register` and `/api/login` requires `Authorization: Bearer <token>`.

| Method | Route | Request Body | Success | Errors |
|---|---|---|---|---|
| `POST` | `/api/register` | `name`, `email`, `password` (min 8) | `201` `{ token, user }` | `422` |
| `POST` | `/api/login` | `email`, `password` | `200` `{ token, user }` | `401`, `422` |
| `POST` | `/api/logout` | — | `204` | `401` |
| `GET` | `/api/boards` | — | `200` `[ board, ... ]` | `401` |
| `POST` | `/api/boards` | `name`, `with_default_columns?` (bool, default `false`) | `201` `board` | `401`, `422` |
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
| `POST` | `/api/cards/{id}/status` | `status_key` (`todo`\|`in_progress`\|`in_review`\|`done`), `position?` | `200` `card` | `401`, `404`, `422` |

### Response Shapes

```json
// Board (GET /api/boards/{id})
{
  "id": 1,
  "name": "Payments",
  "key_prefix": "PA",
  "is_starred": false,
  "created_at": "...",
  "updated_at": "...",
  "columns": [
    {
      "id": 1,
      "board_id": 1,
      "name": "To Do",
      "position": 0,
      "is_done": false,
      "status_key": "todo",
      "cards": [
        {
          "id": 1,
          "column_id": 1,
          "key": "PA-1",
          "title": "Fix 500 on checkout",
          "description": "Occurs when cart is empty",
          "type": "Bug",
          "priority": "High",
          "status": "To Do",
          "position": 0,
          "completed_at": null,
          "resolved_at": null,
          "created_at": "...",
          "updated_at": "..."
        }
      ]
    }
  ]
}
```

---

## 4. Design Decisions

- **Data model & ordering:** Ownership lives on `boards.user_id`; columns and cards inherit ownership via foreign keys with `cascadeOnDelete`. Positions are dense 0-based integers (`0..n-1`) without a unique index on `(column_id, position)` so renumbering inside `DB::transaction(..., 3)` with `lockForUpdate()` never collides mid-update (`App\Services\ColumnOrdering`, `App\Services\CardOrdering`).
- **Deleting a column with cards:** Deleting a column cascades to delete its cards and renumbers remaining columns in the same transaction. The UI asks for confirmation showing how many cards will be removed.
- **Status model & completion:** `columns.status_key` (`todo`, `in_progress`, `in_review`, `done`, unique per board) decouples status from column names. `status` cannot be set directly via `POST /api/columns/{id}/cards` or `PATCH /api/cards/{id}` — it always follows the card's column via `/move` or `/status`. Completion (`completed_at` / `resolved_at`) is driven solely by `column.is_done`.
- **Validation:** Form Requests trim `name`/`title` and lowercase `email` in `prepareForValidation()`. Blank strings, out-of-range positions, cross-board moves, and `parent_id` cycles return `422`.
- **Code structure:** Thin API controllers (`app/Http/Controllers/Api`), Form Requests, Eloquent Resources, Policies (`Response::denyAsNotFound()`), and ordering services. `App\Exceptions\Handler` normalizes all `api/*` `404` responses to `{"message":"Not found."}`.
- **Frontend state & token storage:** Vue 3 `<script setup>` with Pinia (`auth`, `board`, `boards`, `toast`) and Vue Router 4. Sanctum bearer tokens are stored in `localStorage` so refreshes preserve login while satisfying the bearer-token API contract.
- **Testing:** Feature and unit tests in `tests/` run against in-memory SQLite (`phpunit.xml`).

---

## 5. Known Limitations

- **Email reminders:** Reminders only send when `assignee_name` matches the board owner's `name` or `email` (case-insensitive), because boards are single-owner without multi-user sharing.
- **Queue worker:** `.env.example` uses `QUEUE_CONNECTION=sync`, so `php artisan queue:work` is only needed when `QUEUE_CONNECTION=database` is configured.
- **Concurrent edits:** Board edits use last-write-wins without optimistic locking.

---

## 6. AI Use

- **Tools & usage:** I used Claude, Antigravity, and ChatGPT for coding assistance, debugging, and reviewing the implementation. I integrated the OpenAI API to power the optional Ask AI feature.
- **Real mistake caught and fixed:** During code review, we found that `PATCH /api/cards/{id}` (and `POST /api/columns/{id}/cards`) accepted any arbitrary string for `status` (e.g. `{"status": "banana"}`) without moving the card or validating against columns, and `resolution` of `done`/`fixed`/`closed` set `completed_at` even outside a Done column. Fixed by removing `status` from `StoreCardRequest` and `UpdateCardRequest` (and `$tracked` in `CardController::update`) and making `column.is_done` the sole source of completion.

---

## 7. Next Steps

- Run an interactive browser E2E suite (Playwright/Cypress) covering drag-and-drop, status changes, and mobile viewports.
- Replace free-text `assignee_name` with a per-board member directory.
- Add optimistic concurrency checks (`updated_at`) for simultaneous edits across tabs.
