# Laravel 3-Layer Architecture (`3-layer-architecture`)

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
4. A loan lasts 14 days, can be renewed twice, and not if it is overdue or the book is reserved by someone else.
5. Late return fine = overdue days x daily rate, capped at the book price.
6. When a copy is returned and reservations exist, the first one in the queue is notified and has 48 hours.

Money is stored as integers (minor currency unit), never floats.

---

## Directory Structure

```text
app/
├── Providers/
│   └── AppServiceProvider.php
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
- **Policies**: Authorization rules.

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
- Policies are called from Controllers (`authorize`).
- Observers and model events are **not used**: they would make DataAccess trigger Business logic (an upward dependency).
- `#[UsePolicy]` is **not used** on Models, for the same reason.
- Business exceptions are mapped to HTTP responses in `Presentation/Exceptions`. `ValidationException` and Form Requests belong to Presentation.
- **Mass assignment:** `role` on `User` is deliberately **not** in `#[Fillable]`. Otherwise `User::create($request->all())` would let a visitor register as a librarian by sending `role=librarian`. The role is set explicitly inside an Action. It is still cast to the `UserRole` enum.

**Known limitation of this architecture:** the Business layer depends directly on Eloquent (Active Record), so business logic is coupled to the persistence mechanism. Solving this is the point of the next branch.

---

## Data Conventions

- **Enums are the single source of truth.** Status/role columns are plain `string` columns, and the enum (with its Eloquent cast and `Rule::enum()` in Form Requests) is what defines the allowed values. Migrations do **not** import enums, so changing an enum never silently changes an old migration. Default values are set in the Model or in the Action, not hard-coded in a migration.
- **Money** (`price`, `daily_fine_rate`, fine `amount`) is stored as integers.
- **Indexes** follow the queries the rules need (a member's active loans, available copies of a book, the reservation queue of a book, overdue loans, a member's unpaid fines).

---

## Laravel Framework Adaptations

Because files were moved out of Laravel's default `app/Models`, `app/Http/Controllers`, `app/Console`, `app/Listeners`, and `app/Policies` directories, the following changes were needed for Laravel's conventions to keep working:

- **PSR-4 Namespaces**: Classes use namespaces matching their folders under `"App\\": "app/"` in `composer.json`. The folder name is `Src` (capital S) so the namespace matches it exactly.
- **Auth, Factories & Seeders**: Updated `User` imports in `config/auth.php`, `database/factories/UserFactory.php`, and `database/seeders/DatabaseSeeder.php`.
- **Command & Event Discovery** (`bootstrap/app.php`):
  - Registered `app/Src/Presentation/Console` via `withCommands([...])`.
  - Registered `app/Src/Business/Listeners` via `withEvents(discover: [...])` (discovers listeners recursively inside domain subfolders).
- **Factory & Policy Resolution** (`app/Providers/AppServiceProvider.php`):
  - `Factory::guessFactoryNamesUsing(...)` resolves `Model::factory()` to `Database\Factories\*Factory`.
  - `Gate::guessPolicyNamesUsing(...)` resolves the policy of a model to `App\Src\Business\Policies\<Model>\<Model>Policy` (for example `Loan` to `Policies\Loan\LoanPolicy`), so no policy needs explicit registration.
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

Note: `make:model --policy` generates the policy in the default location, so create policies with their own command.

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
