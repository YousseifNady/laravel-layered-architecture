---
trigger: always_on
---

# 3-Layer Architecture (`app/Src/`)

This project follows a strict **3-Layer Architecture** inside `app/Src/` under the `App\Src\*` PSR-4 namespace. Always place new application code in the appropriate layer and follow the directory grouping conventions below.

## Directory & Grouping Conventions

### 1. Business Layer (`App\Src\Business`)
Contains business rules and application use cases, completely independent of HTTP details:
- **Grouped by domain/feature** (`Book/`, `Loan/`, `Fine/`, `Reservation/`, etc.):
  - `app/Src/Business/Actions/<Domain>/` — One use case per class (e.g., `Book/AddBook`, `Loan/BorrowBook`, `Fine/PayFine`, `Reservation/ReserveBook`).
  - `app/Src/Business/Events/<Domain>/` — Domain events dispatched explicitly from Actions (e.g., `Loan/BookReturned`).
  - `app/Src/Business/Listeners/<Domain>/` — Thin event listeners that delegate work to Actions (e.g., `Reservation/NotifyNextReservation`). Discovered recursively via `bootstrap/app.php`.
  - `app/Src/Business/Exceptions/<Domain>/` — Business-specific exceptions (e.g., `Loan/LoanLimitExceeded`, `Book/CopyNotAvailable`). Must know nothing about HTTP status codes or responses.
- **Flat** (no domain subfolders):
  - `app/Src/Business/Jobs/` — Queued background tasks that delegate to Actions (e.g., `SendOverdueReminders`).
  - `app/Src/Business/Mail/` — Mailable classes (e.g., `ReservedBookAvailable`).
- **Grouped by domain**:
  - `app/Src/Business/Policies/<Domain>/` — Authorization policies (e.g., `Loan/LoanPolicy`, `Reservation/ReservationPolicy`).

### 2. DataAccess Layer (`App\Src\DataAccess`)
Responsible solely for persistence and retrieval:
- **Flat**:
  - `app/Src/DataAccess/Models/` — Eloquent models (e.g., `Book`, `Copy`, `Loan`, `Fine`, `Reservation`, `User`). Must remain flat to match `Factory::guessFactoryNamesUsing`.

### 3. Presentation Layer (`App\Src\Presentation`)
Handles incoming HTTP/CLI requests, input validation, and response/exception rendering:
- **Grouped by domain/feature**:
  - `app/Src/Presentation/Http/Requests/<Domain>/` — Form Requests (e.g., `Loan/BorrowBookRequest`). Validation belongs here, never in Business.
- **Flat**:
  - `app/Src/Presentation/Http/Controllers/` — HTTP controllers (e.g., `Controller`, `BookController`, `LoanController`).
  - `app/Src/Presentation/Console/` — Artisan commands (discovered via `bootstrap/app.php`). Call Actions and contain no business logic.
  - `app/Src/Presentation/Exceptions/` — Presentation-level exception handling/mapping from Business exceptions to HTTP/JSON responses.

## Strict Dependency Rules

```text
Presentation  ──▶  Business  ──▶  DataAccess
```

- **No skipped layers**: Controllers and Console commands must NEVER query or import `App\Src\DataAccess\Models\*` directly (even for simple reads — always go through an Action).
- **Anemic models**: Models contain only relations, casts, and query scopes. Never put business rules in Models.
- **No upward dependencies**:
  - Do NOT use Eloquent Observers or model events (DataAccess must never trigger Business logic).
  - Do NOT use the `#[UsePolicy]` attribute on Models (that would reference Business from DataAccess); policy resolution is configured in `PolicyServiceProvider`.
- **HTTP isolation**: Business classes (`Actions`, `Events`, `Listeners`, `Exceptions`, `Jobs`, `Mail`, `Policies`) must NOT import `Illuminate\Http\Request`, `ValidationException`, or HTTP response helpers.
- **Authorization**: Controllers authorize named abilities with `Gate::authorize(...)`. `PolicyServiceProvider` defines the abilities and resolves the domain-grouped Policies. When a policy needs a target record ID, it queries that record itself; Presentation never imports DataAccess Models.

## Controller Request-to-Action Mapping

- Obtain validated input once with `$request->validated()` and keep the result in `$data` or `$filters`. Form Requests may normalize transport values before validation.
- Map validated fields to Action arguments with `Illuminate\Support\Arr::get($data, 'field_name')`.
- Do not use direct array access, `isset()` fallbacks, or casts in Controllers for validated request fields.
- Optional inputs may be absent; pass the `null` returned by `Arr::get()` so the Action can apply its own defaults.
- Required fields are guaranteed by the Form Request. Pass route parameters directly rather than reading them from validated request data.
- Controllers and Form Requests must not import `App\Src\DataAccess` classes. Form Requests validate/normalize transport values; Actions convert validated strings to DataAccess enums when needed.

## Generating Files with Artisan

Never run bare `php artisan make:*` commands (they target Laravel's default `app/` folders). Always pass the full `App\Src\...` class name:

- Model: `php artisan make:model "App\Src\DataAccess\Models\Book" --no-interaction`
- Controller: `php artisan make:controller "App\Src\Presentation\Http\Controllers\BookController" --no-interaction`
- Form Request: `php artisan make:request "App\Src\Presentation\Http\Requests\Loan\BorrowBookRequest" --no-interaction`
- Action: `php artisan make:class "App\Src\Business\Actions\Loan\BorrowBook" --no-interaction`
- Event: `php artisan make:event "App\Src\Business\Events\Loan\BookReturned" --no-interaction`
- Listener: `php artisan make:listener "App\Src\Business\Listeners\Reservation\NotifyNextReservation" --no-interaction`
- Exception: `php artisan make:exception "App\Src\Business\Exceptions\Loan\LoanLimitExceeded" --no-interaction`
- Job: `php artisan make:job "App\Src\Business\Jobs\SendOverdueReminders" --no-interaction`
- Mail: `php artisan make:mail "App\Src\Business\Mail\ReservedBookAvailable" --no-interaction`
- Policy: `php artisan make:policy "App\Src\Business\Policies\Loan\LoanPolicy" --no-interaction`

Do NOT use `make:model --policy` (it puts the policy in `app/Policies`).
