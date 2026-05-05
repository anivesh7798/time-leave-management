# Time Logging & Leave Management

Internal time-tracking and leave-application module. Laravel 11 API + Vue 3 SPA.

## Stack

- Laravel 11, PHP 8.2+
- Vue 3 (Composition API), Vue Router 4, Vite, Tailwind CSS
- Sanctum (token auth)
- SQLite by default; switch to MySQL via `.env`
- PHPUnit

## Setup

```bash
cd backend

cp .env.example .env
php artisan key:generate

composer install
npm install

php artisan migrate --seed
npm run build           # or `npm run dev` while developing the frontend

php artisan serve
```

Open http://127.0.0.1:8000. Demo login: `demo@example.com` / `password`.

### Switching to MySQL

In `backend/.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=time_leave
DB_USERNAME=root
DB_PASSWORD=
```

Create the database, then re-run `php artisan migrate --seed`.

## Tests

```bash
cd backend
php artisan test
```

Tests use an in-memory SQLite database regardless of the dev `.env`.

## Architecture

Standard repository + service layout:

```
Controllers       request / response only
Form Requests     validation rules
Services          business logic, transactions, domain rules
Repositories      DB access (interfaces in Contracts/, Eloquent impls in Eloquent/)
Models            relationships, casts, scopes
```

Repositories are bound to interfaces in `App\Providers\RepositoryServiceProvider`.
Domain failures are thrown as `App\Exceptions\DomainException` and rendered to JSON
422 by the global exception handler in `bootstrap/app.php`.

## API

All routes except `/api/login` and `/api/register` require
`Authorization: Bearer <token>`.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/api/register` | create account, return token |
| POST | `/api/login` | issue token |
| POST | `/api/logout` | revoke current token |
| GET  | `/api/me` | current user |
| GET  | `/api/projects` | active projects (id, name) |
| GET  | `/api/time-logs?date=YYYY-MM-DD` | logs for a date |
| POST | `/api/time-logs` | create one or many logs in a single request |
| GET  | `/api/leaves` | user's leave history |
| POST | `/api/leaves` | apply for leave (start_date, end_date) |

Validation errors come back as `422` with `errors[field][]`.
Business-rule failures come back as `422` with a single `message`.

## Business rules

Enforced in the service layer (and covered by feature tests):

- Single task ≤ 10 hours.
- Total per day ≤ 10 hours; the cap is re-checked inside the transaction
  against existing rows for the same date.
- A time log cannot be saved on a date covered by an approved leave.
- A leave cannot be applied if the user already has time logs in that range.
- Leaves cannot overlap each other.
- Work date cannot be in the future.

## Frontend

```
resources/js/
  api/            axios instance + endpoint helpers
  components/     Login, TimeLog, Leave (single-file components)
  composables/    useApiErrors — converts 422 responses into field/form errors
  stores/         small reactive auth store
  router.js       guards for auth/guest routes
  App.vue, app.js
```

## Notes for future work

- The daily-total check inside `TimeLogService` is wrapped in a transaction
  but is still TOCTOU-vulnerable under high concurrency. Add `lockForUpdate()`
  on a per-user lock row, or move the cap into a DB-side constraint, before
  exposing this to many concurrent writers.
- `/api/projects` is a great candidate for `Cache::remember`; the project
  catalogue rarely changes.
- Heavier reports (weekly / monthly / per-project) belong in a separate
  read model populated by a queued job rather than ad-hoc aggregation.
