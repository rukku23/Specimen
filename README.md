# Specimen — Kanban Bug Tracker

A Trello-style Kanban bug tracker built with **Laravel 9** (Sanctum bearer-token API + SQLite) and **Vue 3** (Pinia, Vue Router, Vite).

---

## Requirements

- **PHP** `^8.0.2` with `pdo_sqlite`, `openssl`, `mbstring`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json` (verified on PHP 8.0.30)
- **Composer** 2.x
- **Node.js** 20+ / 24 LTS and **npm** (verified on Node v24.15.0 / npm 11.12.1)

---

## Fresh-Clone Setup

1. Clone the repository and enter the project directory:

   ```bash
   git clone <repository-url>
   cd "Kanban bug tracker"
   ```

2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Create `.env` from `.env.example` and generate the app key:

   - **macOS / Linux:**
     ```bash
     cp .env.example .env
     php artisan key:generate
     ```
   - **Windows (PowerShell):**
     ```powershell
     Copy-Item .env.example .env
     php artisan key:generate
     ```

4. Create the empty SQLite database file and run migrations:

   - **macOS / Linux:**
     ```bash
     touch database/database.sqlite
     php artisan migrate
     ```
   - **Windows (PowerShell):**
     ```powershell
     New-Item -ItemType File -Path database\database.sqlite -Force
     php artisan migrate
     ```

5. Install frontend dependencies:

   ```bash
   npm ci
   ```

---

## Running the App

### Development (hot reload)

Run Laravel and Vite in two terminals:

```bash
# Terminal 1
php artisan serve
```

```bash
# Terminal 2
npm run dev
```

Open `http://127.0.0.1:8000` in your browser.

### Production build

```bash
npm run build
php artisan serve
```

### Running tests

```bash
php artisan test
```

Tests run against an in-memory SQLite database (`phpunit.xml`).

---

## API Reference

All routes are under `/api` and return JSON. Except `/api/register` and `/api/login`, every route requires `Authorization: Bearer <token>`.

| Method | Route | Request Body | Success | Errors |
|---|---|---|---|---|
| `POST` | `/api/register` | `name`, `email`, `password` (min 8) | `201` `{ token, user }` | `422` |
| `POST` | `/api/login` | `email`, `password` | `200` `{ token, user }` | `401`, `422` |
| `POST` | `/api/logout` | — | `204` | `401` |
| `GET` | `/api/user` | — | `200` `{ id, name, email }` | `401` |
| `GET` | `/api/boards` | — | `200` `[ board, ... ]` | `401` |
| `POST` | `/api/boards` | `name` | `201` `board` | `401`, `422` |
| `GET` | `/api/boards/{id}` | — | `200` `board` with ordered `columns` & `cards` | `401`, `404` |
| `PATCH` | `/api/boards/{id}` | `name` | `200` `board` | `401`, `404`, `422` |
| `DELETE` | `/api/boards/{id}` | — | `204` | `401`, `404` |
| `POST` | `/api/boards/{id}/columns` | `name` | `201` `column` | `401`, `404`, `422` |
| `PATCH` | `/api/columns/{id}` | `name?`, `position?` (0-based) | `200` `column` | `401`, `404`, `422` |
| `DELETE` | `/api/columns/{id}` | — | `204` | `401`, `404` |
| `POST` | `/api/columns/{id}/cards` | `title`, `description?` | `201` `card` | `401`, `404`, `422` |
| `PATCH` | `/api/cards/{id}` | `title?`, `description?` | `200` `card` | `401`, `404`, `422` |
| `DELETE` | `/api/cards/{id}` | — | `204` | `401`, `404` |
| `POST` | `/api/cards/{id}/move` | `column_id`, `position` (0-based) | `200` `card` | `401`, `404`, `422` |

### Response shapes

```json
// user
{ "id": 1, "name": "Alice", "email": "alice@example.com" }

// board (list / create / update)
{ "id": 1, "name": "Payments", "created_at": "...", "updated_at": "..." }

// board detail (GET /api/boards/{id})
{
  "id": 1,
  "name": "Payments",
  "created_at": "...",
  "updated_at": "...",
  "columns": [
    {
      "id": 1,
      "board_id": 1,
      "name": "To do",
      "position": 0,
      "cards": [
        {
          "id": 1,
          "column_id": 1,
          "title": "Fix 500 on checkout",
          "description": "Occurs when cart is empty",
          "position": 0,
          "created_at": "...",
          "updated_at": "..."
        }
      ]
    }
  ]
}
```

---

## Design Decisions & Assumptions

- **Data model & ordering:** Ownership lives solely on `boards.user_id`; columns and cards inherit ownership via foreign keys (`cascadeOnDelete`). Positions are stored as **dense zero-based integers** (`0 .. n-1`) without a unique index on `(column_id, position)` so renumbering rows inside `DB::transaction(..., 3)` never collides mid-update. Reordering and card moves live in `App\Services\ColumnOrdering` and `App\Services\CardOrdering`.
- **Deleting a column with cards:** Deletes the column and cascades its cards, then renumbers remaining columns. The UI asks for confirmation with the card count (`"Delete 'Done' and its 4 cards?"`).
- **Validation:** Trims string inputs (`name`, `title`, lowercased `email`) in Form Requests. Blank/whitespace-only names/titles are rejected (`422`). Out-of-range positions or cross-board card moves return `422` rather than silently clamping.
- **Ownership & 404 uniformity:** Policies (`BoardPolicy`, `ColumnPolicy`, `CardPolicy`) return `Response::denyAsNotFound()` and are attached to routes via `can` middleware so authorization runs **before** Form Request validation. `App\Exceptions\Handler` renders all `api/*` errors as JSON and normalizes every `404` (missing route, missing model, or policy denial) to `{"message":"Not found."}`.
- **Code structure:** Thin API controllers (`app/Http/Controllers/Api`), dedicated Form Requests, API Resources (`JsonResource::withoutWrapping()`), Policies, and two ordering services. Frontend uses Vue 3 `<script setup>`, Pinia (`auth` and `board` stores), Vue Router 4, and a small `fetch` wrapper (`resources/js/api/client.js`).
- **Auth & token storage:** The API uses Sanctum personal access tokens (7-day expiration) stored in `localStorage` so refreshes preserve login, rather than cookie-based SPA auth, to satisfy the bearer-token API contract. Login is rate-limited to 10 attempts/minute per email + IP.
- **Assumptions:** New boards start with zero columns; moving a card to a different board is unsupported (`422`); concurrent edits use last-write-wins.

---

## Test Results

- **Backend (`php artisan test`):** 35 tests passed (unit + feature suites covering auth, token revocation, 401/404 JSON responses, cross-user isolation, validation, board/column/card CRUD, and same-column/cross-column card moves).
- **Frontend (`npm run build`):** Vite production build succeeded (`49` modules transformed).
- **Live HTTP smoke check (`php artisan serve`):** Verified `GET /` returns `200`, unauthenticated `GET /api/boards` returns `401`, and `register` -> `create board` -> `add columns` -> `add card` -> `move card` -> `GET /api/boards/{id}` persists the moved card in the target column.
- **Not verified:** Interactive browser click-through in a real browser window (all UI flows were built and compiled, and API/SPA serving was verified via HTTP).

---

## AI-Use Disclosure & Real Issues Encountered

This project was scaffolded and implemented with AI assistance (Antigravity / Gemini) under the assessment's rules.

Two real issues encountered and corrected during implementation:
1. **PHP 8.0 / Composer 2.11 compatibility:** The local environment runs PHP 8.0.30, so Laravel 9 (`^9.19`) was chosen instead of Laravel 10–13. Composer 2.11's default `policy.advisories.block` and `laravel/pint ^1.0` (which required PHP 8.2+) blocked installation. Fixed by removing `laravel/pint` and setting `"policy": { "advisories": { "block": false } }` in `composer.json`.
2. **Laravel 9 exception handling for 404s:** `Handler::shouldRenderJsonWhen()` does not exist in Laravel 9 (causing a fatal error), and `Response::denyAsNotFound()` throws an `HttpException(404)` rather than `NotFoundHttpException`, which caused foreign-resource 404s to return a different JSON shape than missing-resource 404s in `OwnershipTest`. Fixed by overriding `shouldReturnJson()` and catching `HttpExceptionInterface` with `$e->getStatusCode() === 404` in `app/Exceptions/Handler.php`.

---

## Next Steps

- Run an interactive browser walkthrough (desktop & mobile) and add Playwright/Cypress end-to-end tests.
- Add optimistic locking (e.g., `updated_at` check) to detect concurrent board edits across tabs.
- Add soft deletes / undo for deleted columns and cards, plus optional drag-and-drop and board search.
