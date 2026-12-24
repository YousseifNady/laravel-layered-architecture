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

Implemented business rules:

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
    │   ├── Console/Loan/RemindOverdue.php
    │   ├── Exceptions/Common/BusinessExceptionRenderer.php
    │   └── Http/
    │       ├── Controllers/
    │       │   ├── Controller.php
    │       │   ├── Book/BookController.php
    │       │   ├── Copy/CopyController.php
    │       │   ├── Fine/FineController.php
    │       │   ├── Loan/LoanController.php
    │       │   ├── Reservation/ReservationController.php
    │       │   └── User/AuthController.php
    │       ├── Requests/
    │       │   ├── Book/StoreBookRequest.php
    │       │   ├── Concerns/HasPaginationInputs.php
    │       │   ├── Copy/StoreCopyRequest.php
    │       │   ├── Fine/IndexFinesRequest.php
    │       │   ├── Loan/IndexLoansRequest.php
    │       │   ├── Loan/StoreLoanRequest.php
    │       │   ├── Reservation/IndexBookReservationsRequest.php
    │       │   ├── Reservation/ReserveBookRequest.php
    │       │   ├── User/LoginUserRequest.php
    │       │   └── User/RegisterMemberRequest.php
    │       ├── Resources/
    │       │   ├── Fine/FineResource.php
    │       │   ├── Loan/LoanResource.php
    │       │   └── Reservation/ReservationResource.php
    │       └── Responses/ApiResponse.php
    ├── Business/
    │   ├── Actions/
    │   │   ├── Book/AddBook.php
    │   │   ├── Concerns/PaginatesResults.php
    │   │   ├── Copy/AddCopy.php
    │   │   ├── Fine/PaginateFines.php
    │   │   ├── Fine/PayFine.php
    │   │   ├── Loan/AddLoan.php
    │   │   ├── Loan/PaginateLoans.php
    │   │   ├── Loan/RemindOverdueLoans.php
    │   │   ├── Loan/RenewLoan.php
    │   │   ├── Loan/ReturnCopy.php
    │   │   ├── Reservation/CancelReservation.php
    │   │   ├── Reservation/ExpireReservations.php
    │   │   ├── Reservation/NotifyNextInQueue.php
    │   │   ├── Reservation/PaginateBookReservations.php
    │   │   ├── Reservation/ReserveBook.php
    │   │   ├── User/LoginUser.php
    │   │   ├── User/LogoutUser.php
    │   │   └── User/RegisterMember.php
    │   ├── Events/Loan/BookReturned.php
    │   ├── Exceptions/
    │   │   ├── Base/
    │   │   │   ├── AuthenticationFailedException.php
    │   │   │   ├── BusinessException.php
    │   │   │   ├── BusinessRuleViolationException.php
    │   │   │   ├── InvalidStateTransitionException.php
    │   │   │   └── ResourceNotFoundException.php
    │   │   ├── Book/
    │   │   │   ├── BookAlreadyExistsException.php
    │   │   │   ├── BookNotFoundException.php
    │   │   │   └── BookReservedByOthersException.php
    │   │   ├── Copy/
    │   │   │   ├── CopyAlreadyExistsException.php
    │   │   │   ├── CopyNotAvailableException.php
    │   │   │   └── CopyNotFoundException.php
    │   │   ├── Fine/
    │   │   │   ├── FineAlreadyPaidException.php
    │   │   │   ├── FineNotFoundException.php
    │   │   │   └── UnpaidFineExceededException.php
    │   │   ├── Loan/
    │   │   │   ├── BorrowPeriodExceededException.php
    │   │   │   ├── BorrowTimeNotBeforeDueTImeException.php
    │   │   │   ├── InvalidBorrowTimeFormatException.php
    │   │   │   ├── InvalidDueTimeFormatException.php
    │   │   │   ├── LoanAlreadyReturnedException.php
    │   │   │   ├── LoanLimitExceededException.php
    │   │   │   ├── LoanNotFoundException.php
    │   │   │   ├── LoanOverDueException.php
    │   │   │   └── RenewalLimitReachedException.php
    │   │   ├── Reservation/
    │   │   │   ├── AlreadyReservedException.php
    │   │   │   ├── BookHasAvailableCopyException.php
    │   │   │   ├── ReservationNotCancellableException.php
    │   │   │   └── ReservationNotFoundException.php
    │   │   └── User/
    │   │       ├── InvalidCredentialsException.php
    │   │       └── UserNotFoundException.php
    │   ├── Jobs/
    │   │   ├── Loan/SendOverdueReminders.php
    │   │   └── Reservation/ExpireReservations.php
    │   ├── Listeners/Reservation/NotifyNextReservation.php
    │   ├── Mail/
    │   │   ├── Loan/OverdueLoanReminder.php
    │   │   └── Reservation/ReservedBookAvailable.php
    │   └── Policies/
    │       ├── Book/BookPolicy.php
    │       ├── Copy/CopyPolicy.php
    │       ├── Fine/FinePolicy.php
    │       ├── Loan/LoanPolicy.php
    │       └── Reservation/ReservationPolicy.php
    └── DataAccess/
        ├── Enums/
        │   ├── Concerns/HasValues.php
        │   ├── Copy/CopyStatus.php
        │   ├── Loan/LoanStatus.php
        │   ├── Reservation/ReservationStatus.php
        │   └── User/UserRole.php
        └── Models/
            ├── Book.php
            ├── Copy.php
            ├── Fine.php
            ├── Loan.php
            ├── Reservation.php
            └── User.php
```

**One rule for the whole tree:** everything is grouped by domain, except `Models`, which stays flat. Every domain is named after a model, which is what lets factories and policies be resolved by naming convention.

The tree lists the PHP files currently present; empty `.gitkeep` directories are omitted. `Providers/` is framework wiring, not a layer.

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

## Business Rules: Implementation and Exceptions

| # | Rule | Enforcing Action(s) | Business exception / outcome |
| --- | --- | --- | --- |
| 1 | At most three active loans per member | [`AddLoan`](./app/Src/Business/Actions/Loan/AddLoan.php) | `LoanLimitExceededException` → `422` |
| 2 | Block borrowing when unpaid fines exceed the configured limit | [`AddLoan`](./app/Src/Business/Actions/Loan/AddLoan.php) | `UnpaidFineExceededException` → `422` |
| 3 | A borrowed or otherwise unavailable copy cannot be loaned again | [`AddLoan`](./app/Src/Business/Actions/Loan/AddLoan.php), [`ReturnCopy`](./app/Src/Business/Actions/Loan/ReturnCopy.php) | `CopyNotAvailableException` → `409`; return updates the copy to `available` or `on_hold` |
| 4 | Borrow no longer than 14 days; renew at most twice, only when eligible | [`AddLoan`](./app/Src/Business/Actions/Loan/AddLoan.php), [`RenewLoan`](./app/Src/Business/Actions/Loan/RenewLoan.php) | `InvalidBorrowTimeFormatException`, `InvalidDueTimeFormatException`, `BorrowTimeNotBeforeDueTImeException`, `BorrowPeriodExceededException`, `LoanNotFoundException`, `LoanAlreadyReturnedException`, `LoanOverDueException`, `RenewalLimitReachedException`, `BookReservedByOthersException` |
| 5 | Charge one daily fine per late day (including a partial day), capped at book price | [`ReturnCopy`](./app/Src/Business/Actions/Loan/ReturnCopy.php) | Creates an unpaid `Fine`; returns on time create no fine |
| 6 | Queue reservations; returning a copy notifies the next eligible member for 48 hours | [`ReserveBook`](./app/Src/Business/Actions/Reservation/ReserveBook.php), [`ReturnCopy`](./app/Src/Business/Actions/Loan/ReturnCopy.php), [`NotifyNextInQueue`](./app/Src/Business/Actions/Reservation/NotifyNextInQueue.php), [`CancelReservation`](./app/Src/Business/Actions/Reservation/CancelReservation.php), [`ExpireReservations`](./app/Src/Business/Actions/Reservation/ExpireReservations.php) | `BookNotFoundException`, `BookHasAvailableCopyException`, `AlreadyReservedException`, `ReservationNotFoundException`, `ReservationNotCancellableException` |

Business exceptions inherit from one of four domain roots: `AuthenticationFailedException` (`401`), `ResourceNotFoundException` (`404`), `InvalidStateTransitionException` (`409`), and `BusinessRuleViolationException` (`422`). The Presentation renderer maps these roots to HTTP status codes. Other `BusinessException` instances fall back to `400`. Business exceptions do not inherit HTTP exceptions.

---

## Library API Endpoint Map

All library endpoints require Sanctum authentication. The registration and login endpoints are public; login is throttled to five attempts per minute. Members can see their own loans and fines; librarians can see all.

| Method | Path | Allowed role | Action |
| --- | --- | --- | --- |
| `POST` | `/api/v1/auth/register` | Public; always creates a member | `RegisterMember` |
| `POST` | `/api/v1/auth/login` | Public; throttled | `LoginUser` |
| `POST` | `/api/v1/auth/logout` | Authenticated member or librarian | `LogoutUser` |
| `POST` | `/api/v1/books` | Librarian | `AddBook` |
| `GET` | `/api/v1/books/{bookId}/reservations` | Member or librarian | `PaginateBookReservations` |
| `POST` | `/api/v1/copies` | Librarian | `AddCopy` |
| `GET` | `/api/v1/loans` | Member (own); librarian (all) | `PaginateLoans` |
| `POST` | `/api/v1/loans` | Librarian | `AddLoan` |
| `POST` | `/api/v1/loans/{loanId}/return` | Librarian | `ReturnCopy` |
| `POST` | `/api/v1/loans/{loanId}/renew` | Loan owner or librarian | `RenewLoan` |
| `GET` | `/api/v1/fines` | Member (own); librarian (all) | `PaginateFines` |
| `POST` | `/api/v1/fines/{fineId}/pay` | Librarian | `PayFine` |
| `POST` | `/api/v1/reservations` | Member or librarian | `ReserveBook` |
| `POST` | `/api/v1/reservations/{reservationId}/cancel` | Reservation owner or librarian | `CancelReservation` |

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

## Decision Record

1. **Actions have verb-first names without an `Action` suffix** (`AddLoan`, `ReturnCopy`). Every Action exposes `handle()`.
2. **Business classes are grouped by domain.** When an operation touches several domains, place it with the domain whose state it changes first. Eloquent `Models` are the exception: they stay flat for Laravel conventions.
3. **Persisted enums belong to DataAccess.** Database status and role columns remain strings; Eloquent casts map them to backed enums. Migrations do not depend on enum classes.
4. **Business exceptions use four typed roots.** Presentation maps those roots to HTTP responses; Business exceptions never extend HTTP exceptions.
5. **Policies belong to Business and are grouped by domain.** Controllers pass record IDs to Gate abilities rather than importing DataAccess models; the Policy performs the lookup.
6. **Form Requests own transport validation.** Controllers pass only validated values as named Action arguments. Actions may convert validated strings to domain enums.
7. **Transactions and row locks live in Actions.** An operation that updates related records keeps its atomic database work together; events that notify other workflows are dispatched after commit.
8. **Models stay anemic.** Relationships, casts, fillable attributes, and query scopes belong there; business invariants stay in Actions. No model observers or `#[UsePolicy]`.
9. **Reservations belong to a book, not a copy.** Copies of one book are interchangeable, so a reservation has no `copy_id`; held-copy allocation is based on counts.
10. **Money is integer-valued, and background Jobs implement `ShouldQueue`.** The API prefix remains `/api/v1`.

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

`AddLoan` validates and parses the supplied dates and checks the maximum borrowing period before opening the transaction. Inside the transaction it then checks, in order: copy existence, borrower existence, whether an `on_hold` copy has a current reservation for that borrower, the active-loan limit, and the total unpaid-fine limit. It creates the loan and marks the copy `loaned` only after all checks pass.

The matching exceptions are `InvalidBorrowTimeFormatException`, `InvalidDueTimeFormatException`, `BorrowTimeNotBeforeDueTImeException`, `BorrowPeriodExceededException`, `CopyNotFoundException`, `UserNotFoundException`, `CopyNotAvailableException`, `LoanLimitExceededException`, and `UnpaidFineExceededException`.

The order is deliberate: if more than one rule is violated, the first failing check determines the exception returned to the client.

### Transaction and concurrent borrowing

The copy must be selected inside the database transaction using `lockForUpdate()`. The availability check, member-rule checks, loan creation, and changing the copy status to `loaned` belong to the same transaction.

This serializes competing attempts to borrow the same copy: a second transaction waits for the row lock, then sees the updated state and cannot create another active loan for that copy. The lock must be acquired before checking availability; checking before the transaction or before acquiring the lock leaves a race condition.

### HTTP error mapping

Business exceptions remain independent of HTTP. The Presentation layer maps their base types to HTTP responses:

| Business exception type | HTTP status |
| --- | ---: |
| `AuthenticationFailedException` | `401 Unauthorized` |
| `ResourceNotFoundException` | `404 Not Found` |
| `InvalidStateTransitionException` | `409 Conflict` |
| `BusinessRuleViolationException` | `422 Unprocessable Content` |
| Other `BusinessException` | `400 Bad Request` |

Validation errors are a separate Presentation concern. Laravel's `ValidationException` is not a `BusinessException`; for API requests, register a dedicated exception renderer that returns the same `ApiResponse::error()` envelope with status `422` and the validation errors in its `errors` field. `shouldRenderJsonWhen()` only selects JSON rendering; it does not by itself normalize Laravel's default validation response envelope.

The API currently has no `user_id` input on `POST /api/v1/loans`; the authenticated librarian is the user recorded as the borrower. This is an observable limitation of the current endpoint, not an implied ability to create a loan on behalf of an arbitrary member.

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

The invariant is maintained across `ReturnCopy`, `NotifyNextInQueue`, `AddLoan`,
`CancelReservation`, and `ExpireReservations`. Its rules are therefore distributed
rather than owned in one place; the aggregate in the 4-layer architecture branch
addresses that limitation.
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
| Enum | `php artisan make:enum "App\Src\DataAccess\Enums\Copy\CopyStatus" --string` |
| Controller | `php artisan make:controller "App\Src\Presentation\Http\Controllers\Loan\LoanController"` |
| Form Request | `php artisan make:request "App\Src\Presentation\Http\Requests\Loan\StoreLoanRequest"` |
| Console command | `php artisan make:command "App\Src\Presentation\Console\Loan\RemindOverdue"` |
| Action | `php artisan make:class "App\Src\Business\Actions\Loan\AddLoan"` |
| Event | `php artisan make:event "App\Src\Business\Events\Loan\BookReturned"` |
| Listener | `php artisan make:listener "App\Src\Business\Listeners\Reservation\NotifyNextReservation"` |
| Exception | `php artisan make:exception "App\Src\Business\Exceptions\Loan\LoanLimitExceededException"` |
| Job | `php artisan make:job "App\Src\Business\Jobs\Loan\SendOverdueReminders"` |
| Mail | `php artisan make:mail "App\Src\Business\Mail\Reservation\ReservedBookAvailable"` |
| Policy | `php artisan make:policy "App\Src\Business\Policies\Loan\LoanPolicy"` |

Note: `make:model --policy` generates the policy in the default location, so create policies with their own command and the domain-specific path.

---

## What Hurt: Concrete Trade-offs

These are observed costs in this codebase, not hypothetical concerns:

- **Anemic Models spread invariants across Actions.** The models contain relationships, casts, and scopes, but loan state transitions are coordinated across [`AddLoan`](./app/Src/Business/Actions/Loan/AddLoan.php), [`ReturnCopy`](./app/Src/Business/Actions/Loan/ReturnCopy.php), and [`RenewLoan`](./app/Src/Business/Actions/Loan/RenewLoan.php). The reservation/held-copy invariant spans even more operations; no single object owns it.
- **Actions call other Actions.** [`CancelReservation`](./app/Src/Business/Actions/Reservation/CancelReservation.php) calls [`NotifyNextInQueue`](./app/Src/Business/Actions/Reservation/NotifyNextInQueue.php) after cancelling a notified reservation. [`ExpireReservations`](./app/Src/Business/Actions/Reservation/ExpireReservations.php) also advances that queue. This makes reuse convenient, but business workflows become coupled to one another.
- **Strict layer boundaries cost an extra lookup.** [`LoanController`](./app/Src/Presentation/Http/Controllers/Loan/LoanController.php) authorizes renewal with a loan ID instead of a Model. [`LoanPolicy`](./app/Src/Business/Policies/Loan/LoanPolicy.php) then queries that ID to decide ownership, and the Action loads the loan again to perform the renewal.
- **Simple reads require ceremony.** `GET /api/v1/loans` passes through `IndexLoansRequest`, `LoanController`, [`PaginateLoans`](./app/Src/Business/Actions/Loan/PaginateLoans.php), `LoanResource`, and `ApiResponse`. The boundary is clear, but each small read still needs validation, wiring, serialization, and tests.
- **Business is coupled to Eloquent and the database.** Actions use Eloquent queries, `DB::transaction()`, and `lockForUpdate()` directly. Replacing the persistence engine would change Business code; the current layers do not isolate that dependency.
- **Mail and queue APIs live in Business.** [`NotifyNextInQueue`](./app/Src/Business/Actions/Reservation/NotifyNextInQueue.php) and [`RemindOverdueLoans`](./app/Src/Business/Actions/Loan/RemindOverdueLoans.php) use Laravel's `Mail` facade and queue mailables. Jobs and listeners are also inside Business, so this layer is independent of HTTP, not independent of Laravel.
- **Overdue logic is repeated.** [`Loan::scopeOverdue()`](./app/Src/DataAccess/Models/Loan.php), [`RenewLoan`](./app/Src/Business/Actions/Loan/RenewLoan.php), and [`ReturnCopy`](./app/Src/Business/Actions/Loan/ReturnCopy.php) each interpret the due time for a different operation. A change to overdue semantics must keep those paths aligned.
- **SQLite cannot prove the lock behavior.** The automated suite uses in-memory SQLite, where `lockForUpdate()` is ignored. The row locks and transaction boundaries are present, but race-condition guarantees need integration tests against MySQL or PostgreSQL.
- **The loan endpoint cannot choose a member.** `POST /api/v1/loans` is librarian-only and does not accept a borrower ID; the authenticated librarian is recorded as the borrower. This is a real limitation until the API supports lending on behalf of a member.
- **The custom layout adds Laravel friction.** Generators need fully qualified class names, and command/listener/policy/factory discovery needed explicit wiring. Domain folders also make paths longer, while plain string columns mean the database has no enum constraint.

The dependency contracts are now guarded by architecture tests, and business behavior is covered through HTTP feature tests. Those tests protect the chosen boundaries; they do not remove the coupling and operational trade-offs above.

---

## Run Locally

Requirements: PHP 8.3 or newer, Composer, and the PHP SQLite extension. The example environment uses SQLite, a database queue, and the log mailer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Run the API server in one terminal. Run the queue worker and scheduler in separate terminals so queued mail and scheduled jobs are processed:

```bash
php artisan serve
php artisan queue:work
php artisan schedule:work
```

Inspect registered routes, event listeners, and scheduled tasks with `php artisan route:list`, `php artisan event:list`, and `php artisan schedule:list`. Run the full PHPUnit suite with `php artisan test`; run the formatter with `vendor/bin/pint --dirty --format agent`. The GitHub Actions workflow runs the test suite on pushes and pull requests.

---

## Next Branch

The planned [`4-layer-architecture` branch](https://github.com/YousseifNady/laravel-layered-architecture/tree/4-layer-architecture) is not created yet. When it is, start it from the `v1-3-layers` tag—not from `main`—so the architectural change is isolated:

```bash
git checkout -b 4-layer-architecture v1-3-layers
git diff v1-3-layers..4-layer-architecture
```

---
---

## AI Assistance

AI tools were used as an assistant while building this repository. The rules and skills they were given are kept in `.agents/` and committed on purpose, so anyone can inspect or reuse them. The point of the repository is the architecture itself: the layers, the dependency rules, the folder conventions, and the trade-offs documented above.
