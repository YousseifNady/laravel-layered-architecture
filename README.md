# Laravel 3-Layer Architecture (`3-layer-architecture`)

[![Tests](https://github.com/YousseifNady/laravel-layered-architecture/actions/workflows/tests.yml/badge.svg)](https://github.com/YousseifNady/laravel-layered-architecture/actions/workflows/tests.yml)

This branch demonstrates organizing a Laravel 13 application with the classic **3-Layer Architecture** inside `app/Src/`:

1. **Presentation Layer** (`app/Src/Presentation`)
2. **Business Layer** (`app/Src/Business`)
3. **DataAccess Layer** (`app/Src/DataAccess`)

It is an educational branch. The goal is to see what this architecture looks like with Laravel's conventions, what it costs, and what it leaves unsolved (which the `4-layer-architecture` branch addresses).

The same application (a small library-lending system) is reused in every branch, so the only thing that changes between branches is the architecture.

---

## The Application

A **Member** (`User`) borrows a **Copy** of a **Book**, and can **Reserve** a book when no copy is available.

| Domain | Contains |
| --- | --- |
| `Book` | the catalog of books |
| `Copy` | physical copies of a book (barcode, availability status) |
| `Loan` | borrowing, renewing, returning |
| `Fine` | late-return fines |
| `Reservation` | the waiting queue for a book |
| `User` | members and librarians |

Business rules the code will implement:

1. A member can have at most 3 active loans.
2. A member with unpaid fines above a threshold cannot borrow.
3. A borrowed copy is not available to anyone else.
4. A loan can last up to 14 days and can be renewed at most twice. Renewal is not allowed when the loan is overdue or the book is reserved by someone else.
5. Late return fine = overdue days x daily rate, capped at the book price.
6. When a copy is returned and reservations exist, the first one in the queue is notified and has 48 hours.

Money is stored as integers (minor currency unit), never floats.

---

## Directory Structure

```text
app/
├── Providers/
│   ├── AppServiceProvider.php
│   └── PolicyServiceProvider.php
└── Src/
    ├── Presentation/
    │   ├── Console/<Domain>/
    │   ├── Exceptions/<Domain>/
    │   └── Http/
    │       ├── Controllers/
    │       │   ├── Controller.php        # base controller
    │       │   └── <Domain>/
    │       └── Requests/<Domain>/
    ├── Business/
    │   ├── Actions/<Domain>/
    │   ├── Events/<Domain>/
    │   ├── Exceptions/<Domain>/
    │   ├── Jobs/<Domain>/
    │   ├── Listeners/<Domain>/
    │   ├── Mail/<Domain>/
    │   └── Policies/<Domain>/
    └── DataAccess/
        ├── Enums/
        │   ├── Concerns/HasValues.php
        │   └── <Domain>/
        └── Models/                       # flat
```

`<Domain>` is one of `Book`, `Copy`, `Fine`, `Loan`, `Reservation`, `User`.

**One rule for the whole tree:** everything is grouped by domain, except `Models`, which stays flat. Every domain is named after a model, which is what lets factories and policies be resolved by naming convention.

**Empty folders are intentional.** Every domain folder exists (kept in git with a `.gitkeep`) even when it has no class yet. The folder layout is the subject of this repository, so it is shown in full from the start. `Providers/` is framework wiring, not a layer.

---

## Layers Overview

### 1. Presentation Layer (`App\Src\Presentation`)

Handles incoming requests and delivers responses:

- **Http/Controllers**: HTTP controllers, request/response handling.
- **Http/Requests**: Form Requests. Validation belongs here, not in the Business layer.
- **Console**: Artisan commands. They call Actions and contain no logic.
- **Exceptions**: Maps business exceptions to responses (status codes, JSON).

### 2. Business Layer (`App\Src\Business`)

Contains the application's business rules, independent of HTTP details:

- **Actions**: One use case per class. This is where the rules live.
- **Events & Listeners**: Events are dispatched explicitly from Actions. Listeners stay thin and call Actions.
- **Exceptions**: Business-specific exceptions. They know nothing about HTTP.
- **Jobs**: Queued background tasks. They call Actions instead of duplicating logic.
- **Mail**: Mailable classes.
- **Policies**: Authorization rules, grouped by domain.

### 3. DataAccess Layer (`App\Src\DataAccess`)

Responsible for persistence and retrieval:

- **Models**: Eloquent models with relations, casts, and scopes only. No business rules.
- **Enums**: Backed enums used by the models' casts. They live here, in the lowest layer, so the Models (DataAccess) never depend on the Business layer, while Business, Presentation, factories, and requests can all use them.

---

## Dependency Rules

```text
Presentation  ──▶  Business  ──▶  DataAccess
```

The layers are **strict**:

- A Controller never touches a Model. Even simple reads go through an Action.
- Models stay anemic by design. Rules live in Actions.
- Controllers authorize named Gates; their policies may query target records without importing Models into Presentation.
- Observers and model events are **not used**: they would make DataAccess trigger Business logic (an upward dependency).
- `#[UsePolicy]` is **not used** on Models, for the same reason.
- Business exceptions are mapped to HTTP responses in `Presentation/Exceptions`. `ValidationException` and Form Requests belong to Presentation.
- **Mass assignment:** `role` on `User` is deliberately **not** in `#[Fillable]`. Otherwise `User::create($request->all())` would let a visitor register as a librarian by sending `role=librarian`. The role is set explicitly inside an Action. It is still cast to the `UserRole` enum.

### Passing validated request data to Actions

Controllers obtain validated input once, then map its fields to named Action arguments with `Arr::get($data, 'field_name')`. A Form Request may normalize transport values before validation; for example, `paid=true|false` is normalized to a boolean and validated with Laravel's `boolean` rule. Optional fields can be absent; `Arr::get()` returns `null`, allowing the Action to apply its own defaults. Required fields are guaranteed by the Form Request, and route parameters are passed directly. Controllers should not add `isset()` fallbacks, casts, or duplicate defaults for validated fields, and neither Controllers nor Form Requests should import DataAccess classes.

**Known limitation of this architecture:** the Business layer depends directly on Eloquent (Active Record), so business logic is coupled to the persistence mechanism. Solving this is the point of the next branch.

---

## Data Conventions

- **Persisted enums live in DataAccess.** Status/role columns are plain `string` columns, and Eloquent casts use the corresponding enum. Migrations do **not** import enums, so changing an enum never silently changes an old migration. Controllers and Form Requests do not import DataAccess enums: requests validate transport-level values, and Actions convert validated strings to enums when needed. Default values are set in the Model or in the Action, not hard-coded in a migration.
- **Money** (`price`, `daily_fine_rate`, fine `amount`) is stored as integers.
- **Indexes** follow the queries the rules need (a member's active loans, available copies of a book, the reservation queue of a book, overdue loans, a member's unpaid fines).

---

## Borrowing a Copy

The borrowing use case is implemented in the Business layer. The Action owns the business operation; the Controller only coordinates the request and response.

### Borrowing rules

The configured limits live in `config/library.php`:

| Configuration | Default | Meaning |
| --- | ---: | --- |
| `library.max_loans_count` | `3` | Maximum number of active loans per member |
| `library.max_borrow_days` | `14` | Maximum borrowing period in days |
| `library.max_renewals` | `2` | Maximum number of renewals per loan |
| `library.loan_days` | `14` | Number of days added to the previous due date on renewal |
| `library.max_unpaid_fines` | `100` | Maximum total amount of unpaid fines a member may have and still borrow |

Money is stored as integers in the application's smallest currency unit. The unpaid-fines rule compares the **sum of unpaid fine amounts** with the configured threshold. A member is blocked only when that sum is greater than the threshold.

### Validation order

The borrowing Action checks rules in this order:

1. The requested copy exists. Otherwise, throw `CopyNotFoundException` (`404`).
2. The copy is available. Otherwise, throw `CopyNotAvailableException` (`409`).
3. The member has fewer than the configured maximum active loans. If the member already has 3 active loans, the next borrowing attempt is rejected with `LoanLimitExceededException` (`422`).
4. The member's total unpaid fines do not exceed the configured threshold. Otherwise, throw `UnpaidFineExceededException` (`422`).
5. The borrowing period does not exceed the configured maximum.

The order is deliberate: if more than one rule is violated, the first failing check determines the exception returned to the client.

### Transaction and concurrent borrowing

The copy must be selected inside the database transaction using `lockForUpdate()`. The availability check, member-rule checks, loan creation, and changing the copy status to `loaned` belong to the same transaction.

This serializes competing attempts to borrow the same copy: a second transaction waits for the row lock, then sees the updated state and cannot create another active loan for that copy. The lock must be acquired before checking availability; checking before the transaction or before acquiring the lock leaves a race condition.

### HTTP error mapping

Business exceptions remain independent of HTTP. The Presentation layer maps their base types to HTTP responses:

| Business exception type | HTTP status |
| --- | ---: |
| `ResourceNotFoundException` | `404 Not Found` |
| `InvalidStateTransitionException` | `409 Conflict` |
| `BusinessRuleViolationException` | `422 Unprocessable Content` |
| Other `BusinessException` | `400 Bad Request` |

Validation errors are a separate Presentation concern. Laravel's `ValidationException` is not a `BusinessException`; for API requests, register a dedicated exception renderer that returns the same `ApiResponse::error()` envelope with status `422` and the validation errors in its `errors` field. `shouldRenderJsonWhen()` only selects JSON rendering; it does not by itself normalize Laravel's default validation response envelope.

### Current implementation note

This section documents the intended borrowing contract. Keep it aligned with the Action, route, and exception classes as the implementation evolves. In particular, the copy lock, availability conflict, active-loan threshold (`>=` before creating the next loan), and validation-error renderer must exist in code before considering the use case complete.

---

## Reservations

Reservations are created with `POST /api/v1/reservations` and cancelled with
`POST /api/v1/reservations/{reservationId}/cancel`. A reservation has no `copy_id`:
copies of the same book are interchangeable, so an `on_hold` copy is allocated
by count rather than by identity. The invariant is that a book's number of
`on_hold` copies equals its number of `notified` reservations. Breaking this
invariant can leave copies held for nobody or let a non-owner borrow a held copy.
The notification hold duration is configured by `library.reservation_hold_hours`
and defaults to 48 hours.

The invariant is maintained across four Actions: `ReturnCopy`,
`NotifyNextInQueue`, `BorrowBook` (`AddLoan` in this branch), and
`CancelReservation`. Its rules are therefore distributed rather than owned in one
place; the aggregate in the 4-layer architecture branch addresses that limitation.
The notification listener is queued, while the mailable is sent by the listener
after its transaction completes.

## Returning a Copy

The return operation is handled by the `ReturnCopy` Action in one database transaction. It locks the loan, rejects a loan that has already been returned, records `returned_at`, calculates and creates a fine when needed, and updates the copy status. Reservation demand is the number of unexpired `waiting` and `notified` reservations for the book; supply is the number of its copies already `on_hold`. The returned copy becomes `on_hold` only when demand exceeds supply; otherwise it becomes `available`. The `BookReturned` event is dispatched after the transaction commits.

Late days are calculated from the positive difference between `returned_at` and `due_at` in seconds, divided by 86,400 and rounded up. Returning at or before `due_at` incurs no fine. The fine is `late days × book.daily_fine_rate`, capped at `book.price`; all amounts are integers, and a zero fine does not create a row.

The fine calculation is currently private to `ReturnCopy`. It cannot be shared with another Action without duplication; extracting reusable domain behavior is left to the 4-layer architecture branch.

The return route is `POST /api/v1/loans/{loanId}/return`, following this branch's existing `v1` API prefix.

## Renewing a Loan

The renewal route is `POST /api/v1/loans/{loanId}/renew`. The `RenewLoan` Action locks the loan row and performs the checks in this order:

1. The loan exists; otherwise, return `404`.
2. The loan has not been returned; otherwise, return `409`.
3. The loan is not overdue; otherwise, return `422`. A renewal at the exact due time is allowed.
4. The loan has fewer than `library.max_renewals` renewals; otherwise, return `422`.
5. No other member has a `waiting` or `notified` reservation for the book; otherwise, return `409`. A reservation by the borrowing member does not block renewal.

A successful renewal adds `library.loan_days` to the existing `due_at` value and increments `renewals_count`. Unpaid fines block borrowing only; they do not prevent renewal.

The overdue check is intentionally repeated in `ReturnCopy`, `RenewLoan`, and the overdue-processing Job rather than shared across layers. This is a known limitation of the current architecture. SQLite ignores `lockForUpdate()`, so testing real concurrent renewals requires MySQL or PostgreSQL.

## Paginated Read Endpoints

The read endpoints are `GET /api/v1/loans`, `GET /api/v1/fines`, and `GET /api/v1/books/{bookId}/reservations`. Loans accept `status=active|returned`, and fines accept `paid=true|false` (also `1|0`). Book reservations return the active queue (`waiting` and `notified`) ordered by creation time and then ID.

All three endpoints accept optional `page` and `per_page` inputs. The shared request concern validates them without setting defaults and limits `per_page` to 100. The shared action concern applies page `1` and 15 records per page when those inputs are omitted. The fine filter accepts `paid=true|false`; its Form Request normalizes the validated value to a boolean, which the Action handles. Actions return Laravel `LengthAwarePaginator` instances and preserve filters in pagination links.

Paginated responses use one `ApiResponse::paginated()` envelope: `success`, `message`, `data`, and a `pagination` object containing Laravel's `links` and `meta`.

The strict-mode loan query eager-loads `copy.book` and `fines` before `LoanResource` serialization. Fines expose their IDs through `FineResource` so clients can use them with the payment endpoint.

These simple reads still require a Form Request, an Action, a controller method, a Resource, and route wiring. That ceremony is a cost of the strict layer boundaries; the same shape repeats in the 4-layer branch, where it motivates separating reads from writes (CQRS) as a possible next step.

---

## Background Jobs, Scheduler, and Console

`RemindOverdueLoans` selects active loans whose `due_at` is before the current time, processes them in chunks of 10, and queues one `OverdueLoanReminder` per loan. `SendOverdueReminders` and the `library:remind-overdue` Artisan command are thin entry points that invoke this Action.

There is no `reminded_at` column. Re-running the command or running it on another day can send another reminder for the same overdue loan; this duplicate behavior is accepted for this branch. The reminder job is scheduled daily at 02:00 UTC.

The `ExpireReservations` Action processes `notified` reservations whose `expires_at` has passed in chunks of 10, marks them `expired`, and advances the queue through `NotifyNextInQueue`. If there is no waiting member, that Action releases excess `on_hold` copies. The expiration job is scheduled hourly in UTC.

Both schedule entries use the application's configured timezone, currently UTC. Reminder and reservation-available emails are queued so delivery failures are handled independently by the queue worker.

---

## Authentication and Authorization

Sanctum protects the library routes. Members register and log in through `POST /api/v1/auth/register` and `POST /api/v1/auth/login`; `POST /api/v1/auth/logout` revokes the current token. The login route is throttled, and invalid email/password combinations return the same `401` message. Registration always assigns the `member` role in the Action; the role is never accepted from the request.

Controllers get the actor ID from the authenticated request and do not accept `user_id` as request input. Named Gate abilities are defined in `PolicyServiceProvider`, which delegates to domain-grouped Policies. The Controller passes record IDs to abilities rather than importing a DataAccess Model. For example, renewal authorizes with `Gate::authorize('loans.renew', [$loanId])` instead of passing `Loan::class`; this preserves the strict Presentation boundary. The Policy looks up the loan itself, which costs an additional query. This trade-off is intentional.

Policies use `denyAsNotFound()` when a member requests another member's loan or reservation, avoiding disclosure that the record exists. Named abilities are explicitly defined for now; dynamic registration is deferred.

`UserSeeder`, invoked by `DatabaseSeeder`, creates `admin@example.com` and `member@example.com`, both with the password `password`. These known credentials are blocked from seeding in production and must only be used locally.

---

## Laravel Framework Adaptations

Because files were moved out of Laravel's default `app/Models`, `app/Http/Controllers`, `app/Console`, `app/Listeners`, and `app/Policies` directories, the following changes were needed for Laravel's conventions to keep working:

- **PSR-4 Namespaces**: Classes use namespaces matching their folders under `"App\\": "app/"` in `composer.json`. The folder name is `Src` (capital S) so the namespace matches it exactly.
- **Auth, Factories & Seeders**: Updated `User` imports in `config/auth.php`, `database/factories/UserFactory.php`, and `database/seeders/DatabaseSeeder.php`.
- **Command & Event Discovery** (`bootstrap/app.php`):
  - Registered `app/Src/Presentation/Console` via `withCommands([...])`.
  - Registered `app/Src/Business/Listeners` via `withEvents(discover: [...])` (discovers listeners recursively inside domain subfolders).
- **Factory Resolution** (`app/Providers/AppServiceProvider.php`):
  - `Factory::guessFactoryNamesUsing(...)` resolves `Model::factory()` to `Database\Factories\*Factory`.
- **Policy & Gate Resolution** (`app/Providers/PolicyServiceProvider.php`):
  - `Gate::guessPolicyNamesUsing(...)` resolves domain-grouped policies such as `Loan` to `App\Src\Business\Policies\Loan\LoanPolicy`.
  - Named Gate abilities delegate to the policies. This is intentionally explicit for now; dynamic ability registration is deferred.
- **Strict Eloquent mode** (`AppServiceProvider::boot()`): `Model::preventLazyLoading()`, `Model::preventSilentlyDiscardingAttributes()` and `Model::preventAccessingMissingAttributes()` are enabled outside production. N+1 queries, mass-assigning a non-fillable attribute (such as `role`), and reading an attribute that was not loaded all throw instead of failing silently.

---

## Generating Files with `make:*`

Artisan generators still write to Laravel's default locations, so a plain `php artisan make:model Book` will not create the file under `app/Src/DataAccess/Models`. Overriding every generator was rejected as more machinery than this branch is worth.

Instead, pass the **fully qualified class name** (with backslashes, quoted). Generators use it as-is when it starts with the root namespace:

| Type | Command |
| --- | --- |
| Model | `php artisan make:model "App\Src\DataAccess\Models\Book"` |
| Enum | `php artisan make:enum "App\Src\DataAccess\Enums\Book\CopyStatus" --string` |
| Controller | `php artisan make:controller "App\Src\Presentation\Http\Controllers\Loan\LoanController"` |
| Form Request | `php artisan make:request "App\Src\Presentation\Http\Requests\Loan\BorrowBookRequest"` |
| Console command | `php artisan make:command "App\Src\Presentation\Console\Loan\MarkOverdueLoans"` |
| Action | `php artisan make:class "App\Src\Business\Actions\Loan\BorrowBook"` |
| Event | `php artisan make:event "App\Src\Business\Events\Loan\BookReturned"` |
| Listener | `php artisan make:listener "App\Src\Business\Listeners\Reservation\NotifyNextReservation"` |
| Exception | `php artisan make:exception "App\Src\Business\Exceptions\Loan\LoanLimitExceeded"` |
| Job | `php artisan make:job "App\Src\Business\Jobs\Loan\SendOverdueReminders"` |
| Mail | `php artisan make:mail "App\Src\Business\Mail\Reservation\ReservedBookAvailable"` |
| Policy | `php artisan make:policy "App\Src\Business\Policies\Loan\LoanPolicy"` |

Note: `make:model --policy` generates the policy in the default location, so create policies with their own command and the domain-specific path.

---

## Drawbacks & Trade-offs

Using this structure with Laravel has real costs:

1. **Generators don't know the layout.** The commands above must be typed with full class names (or files created by hand / by the IDE).
2. **Auto-discovery assumes defaults.** Commands, listeners, policies, and factories each needed explicit configuration (see the adaptations above). Anything new that relies on discovery has to be checked the same way.
3. **It is unfamiliar.** Developers who know Laravel's default structure need this README to find their way, and the friction grows with team size.
4. **Deep paths.** Grouping everything by domain makes namespaces longer, and a use case that touches several domains has to be filed under one of them (rule of thumb: the domain whose state it changes first).
5. **No database-level enum constraint.** Because enums are the single source of truth and columns are plain strings, the database itself does not reject an invalid status. The enum cast and Form Request validation do.
6. **Nothing enforces the rules yet.** The dependency rules are conventions until automated architecture tests are added.

**Verdict:** these are real drawbacks of this layout with Laravel, but they do not rule it out, especially for small projects. The cost of these problems is still lower than the cost of letting presentation, business rules, and persistence blur into each other.

---

## AI Assistance

AI tools were used as an assistant while building this repository. The rules and skills they were given are kept in `.agents/` and committed on purpose, so anyone can inspect or reuse them. The point of the repository is the architecture itself: the layers, the dependency rules, the folder conventions, and the trade-offs documented above.
